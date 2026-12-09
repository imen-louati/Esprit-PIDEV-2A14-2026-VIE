<?php

namespace App\Models;

use PDO;

/**
 * Accès aux données du module Alimentation / Points de vente / Commandes.
 * Les requêtes viennent du projet « projet_integre » (alimentation.php, point_vente.php,
 * alim_point_vente.php, commande.php), adaptées à la table `users` de VIE.
 */
final class ShopModel
{
    public function __construct(private PDO $db)
    {
    }

    // ------------------------------------------------------------------ alimentation

    public function alimentations(): array
    {
        return $this->db->query(
            "SELECT a.id_alim, a.id_patient, a.regime,
                    CONCAT(u.first_name, ' ', u.last_name) AS patient_nom
             FROM alimentation a
             LEFT JOIN users u ON u.id = a.id_patient
             ORDER BY a.id_alim DESC"
        )->fetchAll();
    }

    public function alimentation(int $id): ?array
    {
        $st = $this->db->prepare('SELECT id_alim, id_patient, regime FROM alimentation WHERE id_alim = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function createAlimentation(int $idPatient, string $regime): int
    {
        $st = $this->db->prepare('INSERT INTO alimentation (id_patient, regime) VALUES (:p, :r)');
        $st->execute(['p' => $idPatient, 'r' => $regime]);
        return (int) $this->db->lastInsertId();
    }

    public function updateAlimentation(int $id, int $idPatient, string $regime): void
    {
        $st = $this->db->prepare('UPDATE alimentation SET id_patient = :p, regime = :r WHERE id_alim = :id');
        $st->execute(['p' => $idPatient, 'r' => $regime, 'id' => $id]);
    }

    public function deleteAlimentation(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM alimentation WHERE id_alim = :id');
        $st->execute(['id' => $id]);
        return $st->rowCount() > 0;
    }

    /** Patients actifs, pour le menu déroulant du formulaire admin. */
    public function patients(): array
    {
        return $this->db->query(
            "SELECT id, first_name, last_name FROM users
             WHERE role = 'patient' AND status = 'active' ORDER BY last_name, first_name"
        )->fetchAll();
    }

    public function patientExists(int $id): bool
    {
        $st = $this->db->prepare("SELECT 1 FROM users WHERE id = :id AND role = 'patient'");
        $st->execute(['id' => $id]);
        return (bool) $st->fetchColumn();
    }

    /**
     * Produits proposés au patient sur la carte : uniquement ceux qui sont vendus dans au
     * moins un point de vente. On n'expose ni id_patient ni les données d'un autre patient.
     */
    public function catalogue(): array
    {
        return $this->db->query(
            'SELECT DISTINCT a.id_alim, a.regime
             FROM alimentation a
             JOIN alim_point_vente apv ON apv.id_alim = a.id_alim
             ORDER BY a.regime, a.id_alim'
        )->fetchAll();
    }

    // ------------------------------------------------------------------ points de vente

    public function pointsVente(): array
    {
        return $this->db->query('SELECT * FROM point_vente ORDER BY ville, nom')->fetchAll();
    }

    public function pointVente(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM point_vente WHERE id_pv = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function createPointVente(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO point_vente (nom, ville, adresse, latitude, longitude)
             VALUES (:nom, :ville, :adresse, :latitude, :longitude)'
        );
        $st->execute($d);
        return (int) $this->db->lastInsertId();
    }

    public function updatePointVente(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE point_vente SET nom = :nom, ville = :ville, adresse = :adresse,
                    latitude = :latitude, longitude = :longitude WHERE id_pv = :id'
        );
        $st->execute($d + ['id' => $id]);
    }

    public function deletePointVente(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM point_vente WHERE id_pv = :id');
        $st->execute(['id' => $id]);
        return $st->rowCount() > 0;
    }

    /**
     * Points de vente géolocalisés.
     *  $idAlim > 0 : seulement ceux qui proposent ce produit (avec prix et stock)
     *  $enStock    : avec $idAlim, ne garde que ceux dont le stock est > 0
     *  $lat/$lng   : ajoute distance_km et trie du plus proche au plus loin (Haversine)
     */
    public function chercherPoints(int $idAlim, ?float $lat, ?float $lng, bool $enStock, int $limit = 0): array
    {
        $select = 'p.id_pv, p.nom, p.adresse, p.ville, p.latitude, p.longitude';
        $from = 'FROM point_vente p';
        $where = 'WHERE p.latitude IS NOT NULL AND p.longitude IS NOT NULL';
        $params = [];

        if ($idAlim > 0) {
            $select .= ', apv.prix, apv.stock';
            $from .= ' JOIN alim_point_vente apv ON apv.id_pv = p.id_pv';
            $where .= ' AND apv.id_alim = :id_alim';
            $params['id_alim'] = $idAlim;
            if ($enStock) {
                $where .= ' AND apv.stock > 0';
            }
        }

        $order = 'ORDER BY p.ville, p.nom';
        if ($lat !== null && $lng !== null) {
            // un placeholder par occurrence (ATTR_EMULATE_PREPARES = false)
            $select .= ', 6371 * ACOS(LEAST(1, COS(RADIANS(:lat1)) * COS(RADIANS(p.latitude))
                        * COS(RADIANS(p.longitude) - RADIANS(:lng1))
                        + SIN(RADIANS(:lat2)) * SIN(RADIANS(p.latitude)))) AS distance_km';
            $params['lat1'] = $params['lat2'] = $lat;
            $params['lng1'] = $lng;
            $order = 'ORDER BY distance_km ASC';
        }

        $sql = "SELECT $select $from $where $order" . ($limit > 0 ? ' LIMIT ' . (int) $limit : '');
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    // ------------------------------------------------------------------ prix et stock

    public function liaisons(): array
    {
        return $this->db->query(
            'SELECT apv.id_alim, apv.id_pv, apv.prix, apv.stock, a.regime, p.nom, p.ville
             FROM alim_point_vente apv
             JOIN alimentation a ON a.id_alim = apv.id_alim
             JOIN point_vente p ON p.id_pv = apv.id_pv
             ORDER BY apv.id_alim, apv.id_pv'
        )->fetchAll();
    }

    public function liaison(int $idAlim, int $idPv): ?array
    {
        $st = $this->db->prepare('SELECT id_alim, id_pv, prix, stock FROM alim_point_vente WHERE id_alim = :a AND id_pv = :p');
        $st->execute(['a' => $idAlim, 'p' => $idPv]);
        return $st->fetch() ?: null;
    }

    /** Ajoute la liaison, ou met à jour prix et stock si elle existe déjà. */
    public function saveLiaison(int $idAlim, int $idPv, float $prix, int $stock): void
    {
        $st = $this->db->prepare(
            'INSERT INTO alim_point_vente (id_alim, id_pv, prix, stock) VALUES (:a, :p, :prix, :stock)
             ON DUPLICATE KEY UPDATE prix = VALUES(prix), stock = VALUES(stock)'
        );
        $st->execute(['a' => $idAlim, 'p' => $idPv, 'prix' => $prix, 'stock' => $stock]);
    }

    public function deleteLiaison(int $idAlim, int $idPv): bool
    {
        $st = $this->db->prepare('DELETE FROM alim_point_vente WHERE id_alim = :a AND id_pv = :p');
        $st->execute(['a' => $idAlim, 'p' => $idPv]);
        return $st->rowCount() > 0;
    }

    // ------------------------------------------------------------------ commandes

    private const COMMANDES_SQL = "SELECT c.id_commande, c.id_patient, c.id_alim, c.id_pv, c.quantite,
                c.prix_unitaire, c.statut, c.date_commande, a.regime, p.nom, p.ville,
                CONCAT(u.first_name, ' ', u.last_name) AS patient_nom
         FROM commande c
         LEFT JOIN alimentation a ON a.id_alim = c.id_alim
         LEFT JOIN point_vente p ON p.id_pv = c.id_pv
         LEFT JOIN users u ON u.id = c.id_patient";

    public function commandes(): array
    {
        return $this->db->query(self::COMMANDES_SQL . ' ORDER BY c.id_commande DESC')->fetchAll();
    }

    public function commandesDuPatient(int $idPatient): array
    {
        $st = $this->db->prepare(self::COMMANDES_SQL . ' WHERE c.id_patient = :p ORDER BY c.id_commande DESC');
        $st->execute(['p' => $idPatient]);
        return $st->fetchAll();
    }

    /**
     * Commande d'une unité. Le stock diminue de 1 uniquement si la commande est enregistrée.
     * Retourne ['ok' => true, 'id_commande' => n, 'stock_restant' => n]
     *      ou ['ok' => false, 'code' => 404|409, 'error' => '...'].
     */
    public function commander(int $idPatient, int $idAlim, int $idPv): array
    {
        $this->db->beginTransaction();
        try {
            // Décrément atomique : ne réussit que si stock > 0, donc jamais de stock négatif,
            // même si deux patients commandent exactement en même temps.
            $up = $this->db->prepare(
                'UPDATE alim_point_vente SET stock = stock - 1 WHERE id_alim = :a AND id_pv = :p AND stock > 0'
            );
            $up->execute(['a' => $idAlim, 'p' => $idPv]);

            if ($up->rowCount() === 0) {
                $this->db->rollBack();
                return $this->liaison($idAlim, $idPv) !== null
                    ? ['ok' => false, 'code' => 409, 'error' => 'Stock insuffisant : commande refusée.']
                    : ['ok' => false, 'code' => 404, 'error' => 'Produit non proposé dans ce point de vente.'];
            }

            $row = $this->db->prepare('SELECT prix, stock FROM alim_point_vente WHERE id_alim = :a AND id_pv = :p');
            $row->execute(['a' => $idAlim, 'p' => $idPv]);
            $info = $row->fetch();

            $ins = $this->db->prepare(
                "INSERT INTO commande (id_patient, id_alim, id_pv, quantite, prix_unitaire, statut)
                 VALUES (:patient, :a, :p, 1, :prix, 'validee')"
            );
            $ins->execute(['patient' => $idPatient, 'a' => $idAlim, 'p' => $idPv, 'prix' => $info['prix']]);
            $id = (int) $this->db->lastInsertId();

            $this->db->commit();
            return ['ok' => true, 'id_commande' => $id, 'stock_restant' => (int) $info['stock']];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
