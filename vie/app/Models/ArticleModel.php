<?php
namespace App\Models;

use PDO;

class ArticleModel
{
    public function __construct(private PDO $db) {}

    private function run(string $sql, array $p = []): \PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s;
    }

    private const SELECT = 'SELECT a.*, c.nom AS categorie, CONCAT(u.first_name," ",u.last_name) AS auteur
        FROM article a JOIN categorie c ON c.id_cat=a.id_cat LEFT JOIN users u ON u.id=a.id_auteur';

    public function categories(): array
    {
        return $this->run('SELECT c.*, COUNT(a.id_art) AS total FROM categorie c LEFT JOIN article a ON a.id_cat=c.id_cat GROUP BY c.id_cat, c.nom ORDER BY c.nom')->fetchAll();
    }

    /* Métier classique : recherche, filtre par catégorie et tri */
    public function search(string $q, int $cat, string $tri): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (a.titre LIKE :q1 OR a.contenu LIKE :q2)';
            $p['q1'] = $p['q2'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if ($cat > 0) {
            $sql .= ' AND a.id_cat=:c';
            $p['c'] = $cat;
        }
        $order = ['recent' => 'a.created_at DESC', 'vues' => 'a.vues DESC', 'titre' => 'a.titre'];
        return $this->run($sql . ' ORDER BY ' . ($order[$tri] ?? $order['recent']), $p)->fetchAll();
    }

    /* Métier avancé : score = profil patient (50) + même catégorie (30) + popularité + fraîcheur (20) */
    public function recommend(string $cancer, int $cat = 0, int $exclude = 0): array
    {
        $all = $this->run(self::SELECT)->fetchAll();
        $cancer = mb_strtolower(trim($cancer));
        $list = [];
        foreach ($all as $a) {
            if ((int) $a['id_art'] === $exclude) {
                continue;
            }
            $match = $cancer !== '' && str_contains($cancer, mb_strtolower($a['categorie']));
            $days = max(0, (time() - strtotime($a['created_at'])) / 86400);
            $a['score'] = ($match ? 50 : 0) + ((int) $a['id_cat'] === $cat ? 30 : 0)
                + 10 * log10(1 + $a['vues']) + max(0, 20 - $days / 3);
            $a['raison'] = $match ? 'Lié à votre suivi' : ((int) $a['id_cat'] === $cat ? 'Même catégorie' : 'Populaire ou récent');
            $list[] = $a;
        }
        usort($list, fn($x, $y) => $y['score'] <=> $x['score']);
        return array_slice($list, 0, 3);
    }

    public function find(int $id): ?array
    {
        return $this->run(self::SELECT . ' WHERE a.id_art=:id', ['id' => $id])->fetch() ?: null;
    }

    public function view(int $id): void
    {
        $this->run('UPDATE article SET vues=vues+1 WHERE id_art=:id', ['id' => $id]);
    }

    public function saveArticle(int $id, array $d, int $author): void
    {
        if ($id > 0) {
            $this->run('UPDATE article SET id_cat=:id_cat, titre=:titre, contenu=:contenu WHERE id_art=:id', $d + ['id' => $id]);
        } else {
            $this->run('INSERT INTO article (id_cat,titre,contenu,id_auteur) VALUES (:id_cat,:titre,:contenu,:a)', $d + ['a' => $author]);
        }
    }

    public function saveCategory(int $id, string $nom): void
    {
        $id > 0 ? $this->run('UPDATE categorie SET nom=:n WHERE id_cat=:id', ['n' => $nom, 'id' => $id])
            : $this->run('INSERT INTO categorie (nom) VALUES (:n)', ['n' => $nom]);
    }

    public function delete(string $type, int $id): void
    {
        $this->run($type === 'cat' ? 'DELETE FROM categorie WHERE id_cat=:id' : 'DELETE FROM article WHERE id_art=:id', ['id' => $id]);
    }
}
