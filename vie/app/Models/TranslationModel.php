<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Cache des traductions de blogs (table blog_traduction, PDO, requêtes préparées).
 */
class TranslationModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Traduction en cache, seulement si elle correspond au texte actuel du blog. */
    public function findValid(int $idBlog, string $langue, string $hashSource): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT langue_source, titre, contenu, fournisseur
             FROM blog_traduction
             WHERE id_blog = :blog AND langue = :langue AND hash_source = :hash
             LIMIT 1'
        );
        $stmt->execute(['blog' => $idBlog, 'langue' => $langue, 'hash' => $hashSource]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Crée ou remplace la traduction (clé unique id_blog + langue). */
    public function save(int $idBlog, string $langue, ?string $source, string $titre, string $contenu, string $hashSource, string $fournisseur): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO blog_traduction (id_blog, langue, langue_source, titre, contenu, hash_source, fournisseur)
             VALUES (:blog, :langue, :source, :titre, :contenu, :hash, :fournisseur)
             ON DUPLICATE KEY UPDATE langue_source = VALUES(langue_source), titre = VALUES(titre),
                 contenu = VALUES(contenu), hash_source = VALUES(hash_source), fournisseur = VALUES(fournisseur),
                 created_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            'blog' => $idBlog,
            'langue' => $langue,
            'source' => $source !== '' ? $source : null,
            'titre' => $titre,
            'contenu' => $contenu,
            'hash' => $hashSource,
            'fournisseur' => $fournisseur,
        ]);
    }
}
