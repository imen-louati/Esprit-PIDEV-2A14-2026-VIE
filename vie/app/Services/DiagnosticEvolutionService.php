<?php

namespace App\Services;

use PDO;

/**
 * Historique évolutif et comparaison des diagnostics d'un patient.
 *
 * Règles métier :
 *  - chaque diagnostic porte un niveau de gravité de 1 (faible) à 4 (critique) ;
 *  - la tendance entre deux fiches consécutives vient de l'écart de gravité :
 *    négatif = amélioration, nul = stable, positif = aggravation ;
 *  - un médecin ne voit que les diagnostics qu'il a lui-même rédigés ;
 *  - ce service ne gère pas les droits d'accès : le contrôleur les vérifie avant de l'appeler.
 */
final class DiagnosticEvolutionService
{
    public const GRAVITY = [1 => 'Faible', 2 => 'Modéré', 3 => 'Élevé', 4 => 'Critique'];
    public const STATUSES = ['initial', 'amelioration', 'stable', 'aggravation'];

    private const COLUMNS = 'g.id, g.patient_id, g.doctor_id, g.title, g.summary, g.cancer_type, g.stage,
        g.niveau_gravite, g.symptomes_cles, g.traitement_prescrit, g.statut_evolution, g.diagnostic_parent_id, g.created_at,
        d.first_name AS d_first, d.last_name AS d_last, d.speciality AS d_speciality';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /* ----------------------------- tendance ----------------------------- */

    public static function trend(int $delta): string
    {
        if ($delta < 0) {
            return 'amelioration';
        }
        return $delta > 0 ? 'aggravation' : 'stable';
    }

    /* ------------------------------ lecture ------------------------------ */

    /**
     * Tous les diagnostics d'un patient, du plus ancien au plus récent,
     * avec la tendance calculée par rapport à la fiche précédente.
     *
     * @return list<array<string, mixed>>
     */
    public function getPatientTimeline(int $patientId, ?int $doctorId = null): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM diagnostics g JOIN users d ON d.id = g.doctor_id WHERE g.patient_id = :p';
        $params = ['p' => $patientId];
        if ($doctorId !== null) {
            $sql .= ' AND g.doctor_id = :d';
            $params['d'] = $doctorId;
        }
        $sql .= ' ORDER BY g.created_at ASC, g.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $timeline = [];
        $previous = null;
        foreach ($stmt->fetchAll() as $row) {
            $row['niveau_gravite'] = $this->level($row['niveau_gravite']);
            if ($previous === null) {
                $row['delta'] = 0;
                $row['trend'] = 'initial';
                $row['days_since_previous'] = null;
            } else {
                $row['delta'] = $row['niveau_gravite'] - $previous['niveau_gravite'];
                $row['trend'] = self::trend($row['delta']);
                $row['days_since_previous'] = $this->daysBetween($previous['created_at'], $row['created_at']);
            }
            $timeline[] = $row;
            $previous = $row;
        }
        return $timeline;
    }

    /** Dernier diagnostic connu (rappel affiché au médecin avant une nouvelle saisie). */
    public function getLatestSummary(int $patientId, ?int $doctorId = null): ?array
    {
        $timeline = $this->getPatientTimeline($patientId, $doctorId);
        if ($timeline === []) {
            return null;
        }
        $latest = end($timeline);
        $latest['days_ago'] = $this->daysBetween($latest['created_at'], date('Y-m-d H:i:s'));
        return $latest;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM diagnostics g JOIN users d ON d.id = g.doctor_id WHERE g.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['niveau_gravite'] = $this->level($row['niveau_gravite']);
        return $row;
    }

    /** Diagnostic visible par l'utilisateur : le médecin auteur ou le patient concerné. */
    public function getForViewer(int $id, string $role, int $userId): ?array
    {
        $row = $this->getById($id);
        if ($row === null) {
            return null;
        }
        $owner = $role === 'medecin' ? (int) $row['doctor_id'] : (int) $row['patient_id'];
        return $owner === $userId ? $row : null;
    }

    /* ------------------------------ comparaison ------------------------------ */

    /**
     * Compare deux fiches (la plus ancienne est toujours A) sur quatre axes :
     * gravité, symptômes, traitements et délai écoulé.
     */
    public function compareTwoDiagnostics(array $diagA, array $diagB): array
    {
        $a = $diagA;
        $b = $diagB;
        if ($this->isAfter($a, $b)) {
            [$a, $b] = [$b, $a];
        }

        $from = $this->level($a['niveau_gravite']);
        $to = $this->level($b['niveau_gravite']);
        $delta = $to - $from;

        $symptoms = $this->diffLists($a['symptomes_cles'] ?? null, $b['symptomes_cles'] ?? null);
        $treatments = $this->diffLists($a['traitement_prescrit'] ?? null, $b['traitement_prescrit'] ?? null);

        return [
            'a' => $a,
            'b' => $b,
            'gravity' => [
                'from' => $from,
                'to' => $to,
                'delta' => $delta,
                'trend' => self::trend($delta),
                'from_label' => self::GRAVITY[$from],
                'to_label' => self::GRAVITY[$to],
            ],
            'symptoms' => [
                'disparus' => $symptoms['removed'],
                'persistants' => $symptoms['kept'],
                'nouveaux' => $symptoms['added'],
            ],
            'treatments' => [
                'arretes' => $treatments['removed'],
                'maintenus' => $treatments['kept'],
                'ajoutes' => $treatments['added'],
            ],
            'days' => $this->daysBetween($a['created_at'], $b['created_at']),
        ];
    }

    /* ------------------------------ écriture ------------------------------ */

    /**
     * Recalcule le chaînage et la tendance de tous les diagnostics d'un patient rédigés par un médecin.
     * Appelé après chaque enregistrement : la première fiche est « initial », les suivantes
     * sont reliées à la précédente et reçoivent leur statut d'évolution.
     */
    public function relink(int $patientId, int $doctorId): void
    {
        $stmt = $this->db->prepare('SELECT id, niveau_gravite FROM diagnostics WHERE patient_id = :p AND doctor_id = :d ORDER BY created_at ASC, id ASC');
        $stmt->execute(['p' => $patientId, 'd' => $doctorId]);
        $update = $this->db->prepare('UPDATE diagnostics SET diagnostic_parent_id = :parent, statut_evolution = :status WHERE id = :id');

        $previous = null;
        foreach ($stmt->fetchAll() as $row) {
            $level = $this->level($row['niveau_gravite']);
            $update->execute([
                'parent' => $previous === null ? null : $previous['id'],
                'status' => $previous === null ? 'initial' : self::trend($level - $previous['level']),
                'id' => (int) $row['id'],
            ]);
            $previous = ['id' => (int) $row['id'], 'level' => $level];
        }
    }

    /* ------------------------------ utilitaires ------------------------------ */

    private function level($value): int
    {
        return max(1, min(4, (int) $value));
    }

    private function isAfter(array $a, array $b): bool
    {
        $ta = strtotime((string) $a['created_at']);
        $tb = strtotime((string) $b['created_at']);
        return $ta > $tb || ($ta === $tb && (int) $a['id'] > (int) $b['id']);
    }

    private function daysBetween(string $from, string $to): int
    {
        $d1 = new \DateTimeImmutable(substr($from, 0, 10));
        $d2 = new \DateTimeImmutable(substr($to, 0, 10));
        return (int) $d1->diff($d2)->format('%a');
    }

    /**
     * Découpe un texte libre en éléments distincts (une ligne, une virgule ou un point-virgule).
     * La clé est le texte normalisé (minuscules, espaces nettoyés), la valeur le texte affichable.
     *
     * @return array<string, string>
     */
    public static function splitItems(?string $text): array
    {
        $items = [];
        foreach (preg_split('/[\r\n,;]+/u', (string) $text) ?: [] as $part) {
            $clean = trim(preg_replace('/\s+/u', ' ', $part) ?? '');
            if ($clean === '') {
                continue;
            }
            $key = mb_strtolower($clean);
            if (!isset($items[$key])) {
                $items[$key] = $clean;
            }
        }
        return $items;
    }

    /** @return array{removed: list<string>, kept: list<string>, added: list<string>} */
    private function diffLists(?string $before, ?string $after): array
    {
        $old = self::splitItems($before);
        $new = self::splitItems($after);
        return [
            'removed' => array_values(array_diff_key($old, $new)),
            'kept' => array_values(array_intersect_key($new, $old)),
            'added' => array_values(array_diff_key($new, $old)),
        ];
    }
}
