<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Accès aux données de la table commentaire (PDO, requêtes préparées).
 * Un commentaire est lié à un blog (id_blog) et à son auteur (id_auteur) : JOIN avec blog et users.
 */
class CommentModel
{
    public const MAX_PAR_JOUR = 20;   // règle métier : anti-spam, 20 commentaires maximum par jour et par utilisateur

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------- CREATE / UPDATE / DELETE ----------

    public function create(int $idBlog, int $idAuteur, string $contenu): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO commentaire (id_blog, id_auteur, contenu) VALUES (:blog, :auteur, :contenu)'
        );
        $stmt->execute(['blog' => $idBlog, 'auteur' => $idAuteur, 'contenu' => $contenu]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $contenu): void
    {
        $stmt = $this->db->prepare('UPDATE commentaire SET contenu = :contenu WHERE id_commentaire = :id');
        $stmt->execute(['contenu' => $contenu, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM commentaire WHERE id_commentaire = :id');
        $stmt->execute(['id' => $id]);
        (new AlertModel())->purgeOrphans(); // efface aussi les citations gardées dans le signalement
    }

    // ---------- READ ----------

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_commentaire, c.id_blog, c.id_auteur, c.contenu, c.created_at, c.updated_at,
                    u.first_name, u.last_name, u.role AS auteur_role
             FROM commentaire c
             JOIN users u ON u.id = c.id_auteur
             WHERE c.id_commentaire = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** JOINTURE commentaire + users : les commentaires d'un blog, du plus ancien au plus récent (comme une conversation). */
    public function findByBlog(int $idBlog, int $limit = 200): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_commentaire, c.id_blog, c.id_auteur, c.contenu, c.created_at, c.updated_at,
                    u.first_name, u.last_name, u.role AS auteur_role
             FROM commentaire c
             JOIN users u ON u.id = c.id_auteur
             WHERE c.id_blog = :blog
             ORDER BY c.created_at ASC, c.id_commentaire ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':blog', $idBlog, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Pour la règle métier « 20 commentaires maximum par jour et par utilisateur ». */
    public function countTodayByAuthor(int $idAuteur): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM commentaire WHERE id_auteur = :auteur AND created_at >= CURDATE()'
        );
        $stmt->execute(['auteur' => $idAuteur]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Back-Office : JOINTURE commentaire + blog + users.
     * $filters : q (texte du commentaire, titre du blog ou nom de l'auteur).
     */
    public function search(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $where = $this->where($filters, $params);

        $stmt = $this->db->prepare(
            'SELECT c.id_commentaire, c.contenu, c.created_at, c.id_blog, b.titre,
                    u.first_name, u.last_name, u.role AS auteur_role
             FROM commentaire c
             JOIN blog b ON b.id_blog = c.id_blog
             JOIN users u ON u.id = c.id_auteur'
            . $where .
            ' ORDER BY c.created_at DESC, c.id_commentaire DESC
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
            'SELECT COUNT(*) FROM commentaire c
             JOIN blog b ON b.id_blog = c.id_blog
             JOIN users u ON u.id = c.id_auteur' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function where(array $filters, array &$params): string
    {
        $q = (string) ($filters['q'] ?? '');
        if ($q === '') {
            return '';
        }

        $like = '%' . addcslashes($q, '%_\\') . '%';
        $params['q_contenu'] = $like;
        $params['q_titre'] = $like;
        $params['q_nom'] = $like;
        return " WHERE (c.contenu LIKE :q_contenu OR b.titre LIKE :q_titre OR CONCAT(u.first_name, ' ', u.last_name) LIKE :q_nom)";
    }
}
