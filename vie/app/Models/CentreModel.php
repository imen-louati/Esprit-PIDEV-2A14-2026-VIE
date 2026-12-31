<?php
namespace App\Models;

use PDO;

class CentreModel
{
    public const ETATS = ['disponible', 'en panne', 'maintenance'];

    public function __construct(private PDO $db) {}

    private function run(string $sql, array $p = []): \PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s;
    }

    /* Métier classique : recherche (nom, ville, équipement), filtre par ville et tri */
    public function search(string $q = '', string $ville = '', string $tri = 'nom'): array
    {
        $sql = 'SELECT c.*, COUNT(e.id_equip) AS total, COALESCE(SUM(e.etat="disponible"),0) AS dispo,
            (SELECT COUNT(*) FROM avis a WHERE a.id_centre=c.id_centre) AS nb_avis,
            (SELECT AVG(a.note) FROM avis a WHERE a.id_centre=c.id_centre) AS note
            FROM centre c LEFT JOIN equipement e ON e.id_centre=c.id_centre WHERE 1=1';
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (c.nom LIKE :q1 OR c.ville LIKE :q2 OR EXISTS
                (SELECT 1 FROM equipement x WHERE x.id_centre=c.id_centre AND x.nom LIKE :q3))';
            $p['q1'] = $p['q2'] = $p['q3'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if ($ville !== '') {
            $sql .= ' AND c.ville=:v';
            $p['v'] = $ville;
        }
        $order = ['nom' => 'c.nom', 'ville' => 'c.ville, c.nom', 'dispo' => 'dispo DESC, c.nom', 'note' => 'note DESC, c.nom'];
        return $this->run($sql . ' GROUP BY c.id_centre, c.nom, c.ville ORDER BY ' . ($order[$tri] ?? 'c.nom'), $p)->fetchAll();
    }

    /* Métier avancé : recommandation = disponibilité (50) + note pondérée (35) + faible charge sur 7 jours (15) */
    public function recommend(string $ville = ''): array
    {
        $moyenne = (float) ($this->run('SELECT AVG(note) FROM avis')->fetchColumn() ?: 3);
        $charges = $this->run('SELECT e.id_centre, COUNT(*) FROM reservation r JOIN equipement e ON e.id_equip=r.id_equip
            WHERE r.date_res BETWEEN :d AND :f GROUP BY e.id_centre',
            ['d' => date('Y-m-d'), 'f' => date('Y-m-d', strtotime('+6 days'))])->fetchAll(PDO::FETCH_KEY_PAIR);
        $list = [];
        foreach ($this->search('', $ville) as $c) {
            $dispo = (int) $c['dispo'];
            if ($dispo === 0) {
                continue;
            }
            /* Moyenne bayésienne : un seul avis 5/5 ne suffit pas à dépasser un centre bien noté par beaucoup */
            $note = ((float) $c['note'] * $c['nb_avis'] + 3 * $moyenne) / ($c['nb_avis'] + 3);
            $charge = min(($charges[$c['id_centre']] ?? 0) / ($dispo * 7), 1);
            $c['score'] = (int) round(50 * $dispo / $c['total'] + 35 * $note / 5 + 15 * (1 - $charge));
            $list[] = $c;
        }
        usort($list, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($list, 0, 3);
    }

    /* Entité réservation */
    public function reservations(int $idUser, bool $all): array
    {
        $p = ['d' => date('Y-m-d')];
        if (!$all) {
            $p['u'] = $idUser;
        }
        return $this->run('SELECT r.*, e.nom AS equipement, c.nom AS centre, u.first_name, u.last_name
            FROM reservation r JOIN equipement e ON e.id_equip=r.id_equip
            JOIN centre c ON c.id_centre=e.id_centre JOIN users u ON u.id=r.id_user
            WHERE r.date_res>=:d' . ($all ? '' : ' AND r.id_user=:u') . ' ORDER BY r.date_res', $p)->fetchAll();
    }

    public function reserver(int $idEquip, int $idUser, string $date): bool
    {
        return $this->run("INSERT INTO reservation (id_equip,id_user,date_res)
            SELECT id_equip,:u,:d FROM equipement WHERE id_equip=:e AND etat='disponible'",
            ['u' => $idUser, 'd' => $date, 'e' => $idEquip])->rowCount() === 1;
    }

    /* Entité avis */
    public function avis(): array
    {
        return $this->run('SELECT a.*, u.first_name FROM avis a JOIN users u ON u.id=a.id_user ORDER BY a.id_avis DESC')->fetchAll();
    }

    public function saveAvis(int $idCentre, int $idUser, int $note, string $commentaire): void
    {
        $this->run('INSERT INTO avis (id_centre,id_user,note,commentaire) VALUES (:c,:u,:n,:t)
            ON DUPLICATE KEY UPDATE note=VALUES(note), commentaire=VALUES(commentaire)',
            ['c' => $idCentre, 'u' => $idUser, 'n' => $note, 't' => $commentaire]);
    }

    /* Annulation / suppression : seulement ses propres lignes, sauf pour l'admin */
    public function remove(string $type, int $id, int $idUser, bool $admin): void
    {
        $sql = $type === 'avis' ? 'DELETE FROM avis WHERE id_avis=:id' : 'DELETE FROM reservation WHERE id_res=:id';
        $p = ['id' => $id];
        if (!$admin) {
            $sql .= ' AND id_user=:u';
            $p['u'] = $idUser;
        }
        $this->run($sql, $p);
    }

    public function villes(): array
    {
        return $this->run('SELECT DISTINCT ville FROM centre ORDER BY ville')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function equipements(): array
    {
        return $this->run('SELECT e.*, c.nom AS centre FROM equipement e JOIN centre c ON c.id_centre=e.id_centre ORDER BY c.nom, e.nom')->fetchAll();
    }

    public function saveCentre(int $id, array $d): void
    {
        $id > 0 ? $this->run('UPDATE centre SET nom=:nom, ville=:ville WHERE id_centre=:id', $d + ['id' => $id])
            : $this->run('INSERT INTO centre (nom,ville) VALUES (:nom,:ville)', $d);
    }

    public function saveEquipement(int $id, array $d): void
    {
        $id > 0 ? $this->run('UPDATE equipement SET id_centre=:id_centre, nom=:nom, etat=:etat WHERE id_equip=:id', $d + ['id' => $id])
            : $this->run('INSERT INTO equipement (id_centre,nom,etat) VALUES (:id_centre,:nom,:etat)', $d);
    }

    public function delete(string $type, int $id): void
    {
        $this->run($type === 'centre' ? 'DELETE FROM centre WHERE id_centre=:id' : 'DELETE FROM equipement WHERE id_equip=:id', ['id' => $id]);
    }
}
