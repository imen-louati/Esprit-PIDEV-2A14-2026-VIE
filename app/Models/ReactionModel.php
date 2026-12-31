<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Accès aux données de la table reaction (PDO, requêtes préparées).
 * Une réaction est liée à un blog (id_blog) et à son auteur (id_auteur) : JOIN avec blog et users.
 */
class ReactionModel
{
    public const TYPES = [
        'like' => "👍 J'aime",
        'love' => '❤️ Love',
        'courage' => '💪 Courage',
        'soutien' => '🤗 Soutien',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------- CREATE / UPDATE / DELETE ----------

    public function create(int $idBlog, int $idAuteur, string $type): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO reaction (id_blog, id_auteur, type) VALUES (:blog, :auteur, :type)'
        );
        $stmt->execute(['blog' => $idBlog, 'auteur' => $idAuteur, 'type' => $type]);
    }

    public function updateType(int $idReaction, string $type): void
    {
        $stmt = $this->db->prepare('UPDATE reaction SET type = :type WHERE id_reaction = :id');
        $stmt->execute(['type' => $type, 'id' => $idReaction]);
    }

    public function delete(int $idReaction): void
    {
        $stmt = $this->db->prepare('DELETE FROM reaction WHERE id_reaction = :id');
        $stmt->execute(['id' => $idReaction]);
    }

    /**
     * Règle métier : 1 réaction par utilisateur et par blog.
     * - aucune réaction existante      => création        ('added')
     * - même type que l'existante      => suppression     ('removed')
     * - type différent de l'existante  => modification    ('changed')
     */
    public function toggle(int $idBlog, int $idAuteur, string $type): string
    {
        $existing = $this->findByBlogAndAuthor($idBlog, $idAuteur);

        if ($existing === null) {
            $this->create($idBlog, $idAuteur, $type);
            return 'added';
        }
        if ($existing['type'] === $type) {
            $this->delete((int) $existing['id_reaction']);
            return 'removed';
        }
        $this->updateType((int) $existing['id_reaction'], $type);
        return 'changed';
    }

    // ---------- READ ----------

    public function findByBlogAndAuthor(int $idBlog, int $idAuteur): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_reaction, type FROM reaction WHERE id_blog = :blog AND id_auteur = :auteur LIMIT 1'
        );
        $stmt->execute(['blog' => $idBlog, 'auteur' => $idAuteur]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Nombre de réactions par type pour un blog (tous les types présents, 0 si aucune). */
    public function countsByType(int $idBlog): array
    {
        $counts = array_fill_keys(array_keys(self::TYPES), 0);
        $stmt = $this->db->prepare('SELECT type, COUNT(*) AS c FROM reaction WHERE id_blog = :blog GROUP BY type');
        $stmt->execute(['blog' => $idBlog]);
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['type']] = (int) $row['c'];
        }
        return $counts;
    }

    /** JOINTURE reaction + users : qui a réagi à ce blog. */
    public function findByBlog(int $idBlog, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id_reaction, r.type, r.created_at, u.id AS user_id, u.first_name, u.last_name, u.role
             FROM reaction r
             JOIN users u ON u.id = r.id_auteur
             WHERE r.id_blog = :blog
             ORDER BY r.id_reaction DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':blog', $idBlog, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Back-Office : JOINTURE reaction + blog + users (auteur de la réaction).
     * $filters : q (titre du blog ou nom), type.
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $where = $this->where($filters, $params);

        $stmt = $this->db->prepare(
            'SELECT r.id_reaction, r.type, r.created_at, r.id_blog, b.titre,
                    u.id AS user_id, u.first_name, u.last_name, u.role
             FROM reaction r
             JOIN blog b ON b.id_blog = r.id_blog
             JOIN users u ON u.id = r.id_auteur'
            . $where .
            ' ORDER BY r.id_reaction DESC
             LIMIT :limit OFFSET :offset'
        );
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
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM reaction r
             JOIN blog b ON b.id_blog = r.id_blog
             JOIN users u ON u.id = r.id_auteur' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Total par type sur tout le site (cartes de statistiques du Back-Office). */
    public function totalsByType(): array
    {
        $totals = array_fill_keys(array_keys(self::TYPES), 0);
        foreach ($this->db->query('SELECT type, COUNT(*) AS c FROM reaction GROUP BY type')->fetchAll() as $row) {
            $totals[$row['type']] = (int) $row['c'];
        }
        return $totals;
    }

    private function where(array $filters, array &$params): string
    {
        $where = [];

        $q = (string) ($filters['q'] ?? '');
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = "(b.titre LIKE :q_titre OR CONCAT(u.first_name, ' ', u.last_name) LIKE :q_nom)";
            $params['q_titre'] = $like;
            $params['q_nom'] = $like;
        }

        $type = (string) ($filters['type'] ?? '');
        if ($type !== '' && array_key_exists($type, self::TYPES)) {
            $where[] = 'r.type = :type';
            $params['type'] = $type;
        }

        return $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    }
}
