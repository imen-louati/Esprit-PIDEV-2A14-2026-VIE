<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Accès aux données de la table blog (PDO, requêtes préparées).
 * Chaque placeholder nommé est unique : la connexion utilise ATTR_EMULATE_PREPARES = false.
 *
 * Cycle de vie d'un blog (validation par l'administrateur) :
 *   en_attente --accepter--> publie        en_attente --décliner--> refuse
 *   publie     --décliner--> refuse        refuse     --accepter--> publie
 *   L'auteur qui modifie son blog le renvoie en 'en_attente'.
 */
class BlogModel
{
    public const STATUTS = ['en_attente', 'publie', 'refuse'];
    public const STATUT_LABELS = [
        'en_attente' => 'En attente de validation',
        'publie' => 'Publié',
        'refuse' => 'Refusé',
    ];
    public const MAX_PAR_JOUR = 3;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * Liste des blogs : JOINTURE blog + users (auteur) + reaction (nombre de réactions).
     * $filters : q (texte), statut, auteur (id utilisateur), pendingFirst (bool : blogs à valider en premier).
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $where = $this->where($filters, $params);
        $order = !empty($filters['pendingFirst'])
            ? "(b.statut = 'en_attente') DESC, b.created_at DESC, b.id_blog DESC"
            : 'b.created_at DESC, b.id_blog DESC';

        $sql = 'SELECT b.id_blog, b.titre, b.contenu, b.statut, b.raison_refus, b.id_auteur, b.created_at, b.updated_at,
                       u.first_name, u.last_name, u.role AS auteur_role,
                       COUNT(r.id_reaction) AS nb_reactions,
                       (SELECT COUNT(*) FROM commentaire c WHERE c.id_blog = b.id_blog) AS nb_commentaires
                FROM blog b
                JOIN users u ON u.id = b.id_auteur
                LEFT JOIN reaction r ON r.id_blog = b.id_blog'
            . $where .
            ' GROUP BY b.id_blog, b.titre, b.contenu, b.statut, b.raison_refus, b.id_auteur, b.created_at, b.updated_at,
                       u.first_name, u.last_name, u.role
                ORDER BY ' . $order . '
                LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(array $filters): int
    {
        $params = [];
        $where = $this->where($filters, $params);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM blog b JOIN users u ON u.id = b.id_auteur' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.id_blog, b.titre, b.contenu, b.statut, b.raison_refus, b.id_auteur, b.created_at, b.updated_at,
                    u.first_name, u.last_name, u.role AS auteur_role,
                    (SELECT COUNT(*) FROM reaction r WHERE r.id_blog = b.id_blog) AS nb_reactions,
                    (SELECT COUNT(*) FROM commentaire c WHERE c.id_blog = b.id_blog) AS nb_commentaires
             FROM blog b
             JOIN users u ON u.id = b.id_auteur
             WHERE b.id_blog = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Un blog écrit par un utilisateur démarre « en attente » ; l'admin peut le publier directement. */
    public function create(string $titre, string $contenu, int $idAuteur, string $statut = 'en_attente'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO blog (titre, contenu, statut, id_auteur) VALUES (:titre, :contenu, :statut, :auteur)'
        );
        $stmt->execute([
            'titre' => $titre,
            'contenu' => $contenu,
            'statut' => $statut,
            'auteur' => $idAuteur,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Modification par l'auteur : le blog repasse « en attente » (nouvelle validation nécessaire). */
    public function updateByAuthor(int $id, string $titre, string $contenu): void
    {
        $stmt = $this->db->prepare(
            "UPDATE blog SET titre = :titre, contenu = :contenu, statut = 'en_attente', raison_refus = NULL
             WHERE id_blog = :id"
        );
        $stmt->execute(['titre' => $titre, 'contenu' => $contenu, 'id' => $id]);
    }

    /** Modification par l'administrateur : il choisit le statut ; le motif n'est gardé que si le blog reste refusé. */
    public function updateByAdmin(int $id, string $titre, string $contenu, string $statut): void
    {
        $stmt = $this->db->prepare(
            "UPDATE blog
             SET titre = :titre, contenu = :contenu, statut = :statut,
                 raison_refus = CASE WHEN :statut_motif = 'refuse' THEN raison_refus ELSE NULL END
             WHERE id_blog = :id"
        );
        $stmt->execute([
            'titre' => $titre,
            'contenu' => $contenu,
            'statut' => $statut,
            'statut_motif' => $statut,
            'id' => $id,
        ]);
    }

    /** Décision de l'administrateur : 'publie' (accepter) ou 'refuse' (décliner, avec motif facultatif). */
    public function moderate(int $id, string $statut, ?string $motif = null): void
    {
        $stmt = $this->db->prepare('UPDATE blog SET statut = :statut, raison_refus = :motif WHERE id_blog = :id');
        $stmt->execute([
            'statut' => $statut,
            'motif' => $statut === 'refuse' ? $motif : null,
            'id' => $id,
        ]);
    }

    /** Les réactions et les commentaires du blog sont supprimés par les clés étrangères (ON DELETE CASCADE). */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM blog WHERE id_blog = :id');
        $stmt->execute(['id' => $id]);
        (new AlertModel())->purgeOrphans(); // efface aussi les citations gardées dans les signalements
    }

    /** Pour la règle métier « 3 blogs maximum par jour et par utilisateur ». */
    public function countTodayByAuthor(int $idAuteur): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM blog WHERE id_auteur = :auteur AND created_at >= CURDATE()');
        $stmt->execute(['auteur' => $idAuteur]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Métier « publications similaires » : blogs publiés (les plus récents) à comparer avec un blog donné.
     * Jointure blog + users pour afficher l'auteur à côté du pourcentage.
     */
    public function findCandidates(int $excludeId, int $limit): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.id_blog, b.titre, b.contenu, b.created_at, b.id_auteur,
                    u.first_name, u.last_name, u.role AS auteur_role
             FROM blog b
             JOIN users u ON u.id = b.id_auteur
             WHERE b.statut = 'publie' AND b.id_blog <> :exclude
             ORDER BY b.created_at DESC, b.id_blog DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':exclude', $excludeId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Compteurs du tableau de bord administrateur. */
    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(statut = 'en_attente'), 0) AS en_attente,
                    COALESCE(SUM(statut = 'publie'), 0) AS publies,
                    COALESCE(SUM(statut = 'refuse'), 0) AS refuses
             FROM blog"
        )->fetch();
        return [
            'total' => (int) $row['total'],
            'en_attente' => (int) $row['en_attente'],
            'publies' => (int) $row['publies'],
            'refuses' => (int) $row['refuses'],
        ];
    }

    private function where(array $filters, array &$params): string
    {
        $where = [];

        $q = (string) ($filters['q'] ?? '');
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = "(b.titre LIKE :q_titre OR b.contenu LIKE :q_contenu OR CONCAT(u.first_name, ' ', u.last_name) LIKE :q_auteur)";
            $params['q_titre'] = $like;
            $params['q_contenu'] = $like;
            $params['q_auteur'] = $like;
        }

        $statut = (string) ($filters['statut'] ?? '');
        if ($statut !== '' && in_array($statut, self::STATUTS, true)) {
            $where[] = 'b.statut = :statut';
            $params['statut'] = $statut;
        }

        $auteur = (int) ($filters['auteur'] ?? 0);
        if ($auteur > 0) {
            $where[] = 'b.id_auteur = :auteur';
            $params['auteur'] = $auteur;
        }

        return $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    }
}
