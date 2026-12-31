<?php

namespace App\Models;

use App\Config\Database;
use PDO;
use PDOException;

/**
 * Cache des résumés de blogs (table blog_resume, PDO, requêtes préparées).
 * Un résumé n'est calculé qu'une fois par blog et par langue, tant que le texte ne change pas (hash_source).
 */
class BlogSummaryModel
{
    private const DDL = 'CREATE TABLE IF NOT EXISTS blog_resume (
        id_resume INT UNSIGNED NOT NULL AUTO_INCREMENT,
        id_blog INT UNSIGNED NOT NULL,
        langue CHAR(2) NOT NULL,
        resume TEXT NOT NULL,
        points TEXT NULL,
        fournisseur VARCHAR(20) NOT NULL,
        hash_source CHAR(64) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_resume),
        UNIQUE KEY uq_resume_blog_langue (id_blog, langue),
        CONSTRAINT fk_resume_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** @return array{resume:string,points:string[],fournisseur:string}|null */
    public function findValid(int $idBlog, string $langue, string $hashSource): ?array
    {
        return $this->withTable(function () use ($idBlog, $langue, $hashSource) {
            $stmt = $this->db->prepare(
                'SELECT resume, points, fournisseur FROM blog_resume
                 WHERE id_blog = :blog AND langue = :langue AND hash_source = :hash LIMIT 1'
            );
            $stmt->execute(['blog' => $idBlog, 'langue' => $langue, 'hash' => $hashSource]);
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }
            $points = json_decode((string) $row['points'], true);
            return [
                'resume' => (string) $row['resume'],
                'points' => is_array($points) ? array_values(array_map('strval', $points)) : [],
                'fournisseur' => (string) $row['fournisseur'],
            ];
        });
    }

    public function save(int $idBlog, string $langue, string $resume, array $points, string $fournisseur, string $hashSource): void
    {
        $this->withTable(function () use ($idBlog, $langue, $resume, $points, $fournisseur, $hashSource) {
            $stmt = $this->db->prepare(
                'INSERT INTO blog_resume (id_blog, langue, resume, points, fournisseur, hash_source)
                 VALUES (:blog, :langue, :resume, :points, :fournisseur, :hash)
                 ON DUPLICATE KEY UPDATE resume = VALUES(resume), points = VALUES(points),
                     fournisseur = VALUES(fournisseur), hash_source = VALUES(hash_source), created_at = CURRENT_TIMESTAMP'
            );
            $stmt->execute([
                'blog' => $idBlog,
                'langue' => $langue,
                'resume' => $resume,
                'points' => json_encode(array_values($points), JSON_UNESCAPED_UNICODE),
                'fournisseur' => $fournisseur,
                'hash' => $hashSource,
            ]);
            return null;
        });
    }

    /** Crée la table au besoin (SQL non importé), puis rejoue l'opération une fois. */
    private function withTable(callable $operation)
    {
        try {
            return $operation();
        } catch (PDOException $e) {
            if ((string) $e->getCode() !== '42S02') {
                throw $e;
            }
            $this->db->exec(self::DDL);
            return $operation();
        }
    }
}
