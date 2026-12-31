<?php

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Security;
use App\Core\Validator;
use App\Services\DiagnosticEvolutionService;

class DiagnosticsController extends Controller
{
    protected string $page = 'diagnostics';
    protected string $title = 'Diagnostics | VIE';
    protected array $allowedRoles = ['patient', 'medecin'];

    private const FREE_TEXT_MAX = 2000;

    private function evolution(): DiagnosticEvolutionService
    {
        return new DiagnosticEvolutionService($this->db);
    }

    public function index(): void
    {
        $column = $this->user->getRole() === 'patient' ? 'patient_id' : 'doctor_id';
        $stmt = $this->db->prepare('SELECT g.id, g.patient_id, g.title, g.summary, g.cancer_type, g.stage, g.created_at,
                g.niveau_gravite, g.symptomes_cles, g.traitement_prescrit, g.statut_evolution,
                d.first_name AS d_first, d.last_name AS d_last, d.speciality AS d_speciality,
                p.first_name AS p_first, p.last_name AS p_last
            FROM diagnostics g
            JOIN users d ON d.id = g.doctor_id
            JOIN users p ON p.id = g.patient_id
            WHERE g.' . $column . ' = :id ORDER BY g.created_at DESC, g.id DESC');
        $stmt->execute(['id' => $this->user->getId()]);
        $rows = $stmt->fetchAll();
        $this->render('diagnostics', [
            'rows' => $rows,
            'analyses' => $this->analysesByDiagnostic(array_column($rows, 'id')),
        ]);
    }

    /**
     * Analyses jointes aux diagnostics donnés, regroupées par diagnostic.
     * Le médecin et le patient n'y accèdent que pour leurs propres diagnostics (la liste vient déjà filtrée).
     *
     * @param list<int|string> $ids
     * @return array<int, list<array<string, mixed>>>
     */
    private function analysesByDiagnostic(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT id, diagnostic_id, patient_id, title, original_name, size_bytes, created_at
            FROM diagnostic_analyses WHERE diagnostic_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
            ORDER BY created_at DESC, id DESC');
        $stmt->execute($ids);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['diagnostic_id']][] = $row;
        }
        return $map;
    }

    public function form(): void
    {
        if ($this->user->getRole() !== 'medecin') {
            $this->forbidden();
        }

        $id = (int) $this->get('id');
        $existing = null;
        if ($id > 0) {
            $stmt = $this->db->prepare('SELECT g.*, p.first_name AS p_first, p.last_name AS p_last
                FROM diagnostics g JOIN users p ON p.id = g.patient_id
                WHERE g.id = :id AND g.doctor_id = :doctor LIMIT 1');
            $stmt->execute(['id' => $id, 'doctor' => $this->user->getId()]);
            $existing = $stmt->fetch() ?: null;
            if ($existing === null) {
                Flash::set('error', 'Diagnostic introuvable.');
                $this->redirect('diagnostics');
            }
        }

        $form = [
            'patient_id' => $existing !== null ? (string) $existing['patient_id'] : $this->get('patient_id'),
            'title' => (string) ($existing['title'] ?? ''),
            'summary' => (string) ($existing['summary'] ?? ''),
            'cancer_type' => (string) ($existing['cancer_type'] ?? ''),
            'stage' => (string) ($existing['stage'] ?? ''),
            'niveau_gravite' => (string) ($existing['niveau_gravite'] ?? '1'),
            'symptomes_cles' => (string) ($existing['symptomes_cles'] ?? ''),
            'traitement_prescrit' => (string) ($existing['traitement_prescrit'] ?? ''),
        ];
        $patients = $this->doctorPatients();
        $isPost = Security::isPost();

        $errors = [];
        if ($isPost) {
            foreach (array_keys($form) as $key) {
                $form[$key] = $this->post($key);
            }
            if ($existing !== null) {
                $form['patient_id'] = (string) $existing['patient_id'];
            }
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = $this->validate($form, $patients, $existing !== null);
                if ($errors === []) {
                    $this->save($existing, $form);
                    Flash::set('success', $existing !== null ? 'Diagnostic mis à jour.' : 'Diagnostic enregistré. Vous pouvez maintenant publier une mise à jour pour les proches.');
                    $this->redirect('diagnostics');
                }
            }
        }

        // Rappel du diagnostic précédent : le dernier connu pour une nouvelle fiche, la fiche liée en modification.
        $previous = null;
        $previousIsParent = false;
        $svc = $this->evolution();
        if ($existing !== null) {
            if (!empty($existing['diagnostic_parent_id'])) {
                $previous = $svc->getForViewer((int) $existing['diagnostic_parent_id'], 'medecin', $this->user->getId());
                $previousIsParent = true;
            }
        } elseif (ctype_digit($form['patient_id']) && in_array($form['patient_id'], array_map(fn($p) => (string) $p['id'], $patients), true)) {
            $previous = $svc->getLatestSummary((int) $form['patient_id'], $this->user->getId());
            // Première ouverture : on repart de l'état précédent plutôt que d'une feuille blanche.
            if (!$isPost && $previous !== null) {
                $form['niveau_gravite'] = (string) $previous['niveau_gravite'];
                $form['traitement_prescrit'] = (string) ($previous['traitement_prescrit'] ?? '');
                $form['cancer_type'] = (string) ($previous['cancer_type'] ?? '');
                $form['stage'] = (string) ($previous['stage'] ?? '');
            }
        }

        $this->title = ($existing !== null ? 'Modifier le diagnostic' : 'Nouveau diagnostic') . ' | VIE';
        $this->render('diagnostic-form', [
            'existing' => $existing,
            'form' => $form,
            'errors' => $errors,
            'patients' => $patients,
            'cancerTypes' => Validator::CANCER_TYPES,
            'stages' => Validator::STAGES,
            'gravityLevels' => DiagnosticEvolutionService::GRAVITY,
            'previous' => $previous,
            'previousIsParent' => $previousIsParent,
        ]);
    }

    /** Frise chronologique : toute l'évolution d'un patient, fiche après fiche. */
    public function history(): void
    {
        $role = $this->user->getRole();
        if ($role === 'medecin') {
            $patientId = (int) $this->get('patient_id');
            $doctorId = $this->user->getId();
            if ($patientId <= 0 || !$this->doctorHasDiagnosticFor($doctorId, $patientId)) {
                Flash::set('error', 'Aucun diagnostic de ce patient dans votre suivi.');
                $this->redirect('diagnostics');
            }
            $stmt = $this->db->prepare('SELECT first_name, last_name FROM users WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $patientId]);
            $p = $stmt->fetch();
            $patientName = $p ? $p['first_name'] . ' ' . $p['last_name'] : 'Patient';
        } else {
            $patientId = $this->user->getId();
            $doctorId = null;
            $patientName = $this->user->getFirstName() . ' ' . $this->user->getLastName();
        }

        $timeline = $this->evolution()->getPatientTimeline($patientId, $doctorId);
        if ($timeline === []) {
            Flash::set('warning', 'Aucun diagnostic enregistré pour le moment.');
            $this->redirect('diagnostics');
        }

        $this->title = 'Historique évolutif | VIE';
        $this->render('diagnostic-history', [
            'timeline' => $timeline,
            'patientId' => $patientId,
            'patientName' => $patientName,
            'analyses' => $this->analysesByDiagnostic(array_column($timeline, 'id')),
        ]);
    }

    /** Comparateur côte à côte de deux fiches d'un même patient. */
    public function compare(): void
    {
        $role = $this->user->getRole();
        $idA = (int) $this->get('a');
        $idB = (int) $this->get('b');
        if ($idA <= 0 || $idB <= 0 || $idA === $idB) {
            Flash::set('warning', 'Choisissez deux fiches différentes à comparer.');
            $this->redirect('diagnostics');
        }

        $svc = $this->evolution();
        $a = $svc->getForViewer($idA, $role, $this->user->getId());
        $b = $svc->getForViewer($idB, $role, $this->user->getId());
        if ($a === null || $b === null) {
            Flash::set('error', 'Diagnostic introuvable.');
            $this->redirect('diagnostics');
        }
        if ((int) $a['patient_id'] !== (int) $b['patient_id']) {
            Flash::set('error', 'Les deux fiches doivent concerner le même patient.');
            $this->redirect('diagnostics');
        }

        $this->title = 'Comparaison de diagnostics | VIE';
        $this->render('diagnostic-compare', [
            'cmp' => $svc->compareTwoDiagnostics($a, $b),
            'patientId' => (int) $a['patient_id'],
        ]);
    }

    private function doctorHasDiagnosticFor(int $doctorId, int $patientId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM diagnostics WHERE doctor_id = :d AND patient_id = :p LIMIT 1');
        $stmt->execute(['d' => $doctorId, 'p' => $patientId]);
        return (bool) $stmt->fetchColumn();
    }

    private function doctorPatients(): array
    {
        $stmt = $this->db->prepare("SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
            JOIN appointments a ON a.patient_id = u.id
            WHERE a.doctor_id = :d AND a.status IN ('confirmed','done') AND u.status = 'active' AND u.role = 'patient'
            ORDER BY u.last_name, u.first_name");
        $stmt->execute(['d' => $this->user->getId()]);
        return $stmt->fetchAll();
    }

    private function validate(array $f, array $patients, bool $isEdit): array
    {
        $errors = [];
        if (!$isEdit && !in_array($f['patient_id'], array_map(fn($p) => (string) $p['id'], $patients), true)) {
            $errors['patient_id'] = 'Choisissez un patient avec qui vous avez un rendez-vous confirmé ou terminé.';
        }
        if (($m = Validator::text($f['title'], 'Titre', 3, 150)) !== null) {
            $errors['title'] = $m;
        }
        if (($m = Validator::text($f['summary'], 'Résumé', 10, 5000)) !== null) {
            $errors['summary'] = $m;
        }
        if ($f['cancer_type'] !== '' && !in_array($f['cancer_type'], Validator::CANCER_TYPES, true)) {
            $errors['cancer_type'] = 'Type de cancer invalide.';
        }
        if ($f['stage'] !== '' && !in_array($f['stage'], Validator::STAGES, true)) {
            $errors['stage'] = 'Stade invalide.';
        }
        if (!in_array($f['niveau_gravite'], ['1', '2', '3', '4'], true)) {
            $errors['niveau_gravite'] = 'Choisissez un niveau de gravité de 1 à 4.';
        }
        if (mb_strlen($f['symptomes_cles']) > self::FREE_TEXT_MAX) {
            $errors['symptomes_cles'] = 'Symptômes : ' . self::FREE_TEXT_MAX . ' caractères maximum.';
        }
        if (mb_strlen($f['traitement_prescrit']) > self::FREE_TEXT_MAX) {
            $errors['traitement_prescrit'] = 'Médicaments : ' . self::FREE_TEXT_MAX . ' caractères maximum.';
        }
        return $errors;
    }

    private function save(?array $existing, array $f): void
    {
        $data = [
            'title' => $f['title'],
            'summary' => $f['summary'],
            'cancer_type' => $this->nullIfEmpty($f['cancer_type']),
            'stage' => $this->nullIfEmpty($f['stage']),
            'gravite' => (int) $f['niveau_gravite'],
            'symptomes' => $this->nullIfEmpty($f['symptomes_cles']),
            'traitement' => $this->nullIfEmpty($f['traitement_prescrit']),
        ];
        if ($existing !== null) {
            $data['id'] = (int) $existing['id'];
            $stmt = $this->db->prepare('UPDATE diagnostics SET title = :title, summary = :summary,
                cancer_type = :cancer_type, stage = :stage, niveau_gravite = :gravite,
                symptomes_cles = :symptomes, traitement_prescrit = :traitement WHERE id = :id');
            $patientId = (int) $existing['patient_id'];
        } else {
            $data['patient_id'] = (int) $f['patient_id'];
            $data['doctor_id'] = $this->user->getId();
            $stmt = $this->db->prepare('INSERT INTO diagnostics (patient_id, doctor_id, title, summary, cancer_type, stage,
                    niveau_gravite, symptomes_cles, traitement_prescrit)
                VALUES (:patient_id, :doctor_id, :title, :summary, :cancer_type, :stage, :gravite, :symptomes, :traitement)');
            $patientId = (int) $f['patient_id'];
        }
        $stmt->execute($data);

        // Relie la fiche à la précédente et recalcule la tendance de toute la chaîne.
        $this->evolution()->relink($patientId, $this->user->getId());
    }
}
