<?php

namespace App\Models;

use App\Config\Database;
use PDO;
use Throwable;

/**
 * Accès aux tables signalement et habilitation_signalement (PDO, requêtes préparées).
 * Un signalement concerne un commentaire (id_commentaire) ou un blog (id_blog), selon type.
 * JOINTURES : signalement + commentaire + blog + users (auteur) + users (personne qui suit le dossier).
 */
class AlertModel
{
    public const NIVEAUX = ['urgent' => 'Urgente', 'eleve' => 'Élevée', 'moyen' => 'Moyenne', 'faible' => 'Faible'];
    public const NIVEAU_BADGES = ['urgent' => 'b-red', 'eleve' => 'b-amber', 'moyen' => 'b-blue', 'faible' => 'b-gray'];
    public const STATUTS = ['nouveau' => 'Nouveau', 'en_cours' => 'Pris en charge', 'traite' => 'Traité', 'sans_suite' => 'Sans suite'];
    public const STATUT_BADGES = ['nouveau' => 'b-pink', 'en_cours' => 'b-violet', 'traite' => 'b-green', 'sans_suite' => 'b-gray'];
    public const RECOMMANDATIONS = [
        'urgent' => 'À lire en premier. Contactez la personne sans attendre, ou confiez le suivi à un professionnel habilité. Si vous pensez qu\'elle est en danger immédiat, appelez les services d\'urgence.',
        'eleve' => 'À lire aujourd\'hui. Un message personnel et une proposition d\'échange avec un professionnel peuvent aider.',
        'moyen' => 'À lire dès que possible. Une réponse bienveillante de la communauté ou de l\'équipe peut suffire.',
        'faible' => 'Aucune action particulière.',
    ];
    public const EMOTIONS = [
        'desespoir' => 'Désespoir', 'isolement' => 'Isolement', 'epuisement' => 'Épuisement', 'tristesse' => 'Tristesse',
        'peur' => 'Peur', 'culpabilite' => 'Culpabilité', 'douleur' => 'Douleur', 'colere' => 'Colère',
    ];
    public const CATEGORIES = [
        'ne_plus_vivre' => 'Ne plus vouloir vivre', 'renoncement' => 'Ne plus pouvoir continuer', 'sans_issue' => 'Perte d\'espoir',
        'fardeau' => 'Se sentir un poids', 'appel_aide' => 'Demande d\'aide', 'solitude' => 'Solitude', 'theme_sensible' => 'Thème sensible',
    ];

    public const TYPES = ['commentaire' => 'Commentaire', 'blog' => 'Blog'];

    private const RANG = ['faible' => 0, 'moyen' => 1, 'eleve' => 2, 'urgent' => 3];
    /** Un signalement visible : niveau moyen ou plus. */
    private const SIGNALE = "s.niveau IN ('moyen','eleve','urgent')";

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Texte analysé pour un blog. Toujours construit ici : les positions du surlignage en dépendent. */
    public static function blogText(string $titre, string $contenu): string
    {
        return $titre . "\n\n" . $contenu;
    }

    /** Colonne qui relie le signalement au texte (valeur fixe, jamais une saisie). */
    private static function column(string $type): string
    {
        return $type === 'blog' ? 'id_blog' : 'id_commentaire';
    }

    // ---------- Enregistrement d'une analyse ----------

    /** @return bool true s'il faut prévenir l'équipe (nouveau signalement, ou priorité plus haute qu'avant) */
    public function saveResult(string $type, int $idTexte, int $idAuteur, string $contenu, array $r, string $source): bool
    {
        $niveau = (string) $r['niveau'];
        $hash = hash('sha256', $contenu);
        $old = $this->findByText($type, $idTexte);
        $keep = $niveau !== 'faible';
        $json = static fn ($v): string => (string) json_encode($v, JSON_UNESCAPED_UNICODE);
        $data = [
            'score' => (int) $r['score'],
            'niveau' => $niveau,
            'confiance' => (int) $r['confiance'],
            'emotions' => $keep ? $json($r['emotions']) : null,
            'expressions' => $keep ? $json($r['expressions']) : null,
            'detail' => $keep ? $json($r['detail']) : null,
            'source' => $source,
            'hash' => $hash,
            'maj' => date('Y-m-d H:i:s'),
        ];

        if ($old === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO signalement (type, ' . self::column($type) . ', id_auteur, score, niveau, confiance, emotions, expressions, detail, source, hash_contenu, created_at, updated_at)
                 VALUES (:type, :texte, :auteur, :score, :niveau, :confiance, :emotions, :expressions, :detail, :source, :hash, :cree, :maj)'
            );
            $stmt->execute($data + ['type' => $type, 'texte' => $idTexte, 'auteur' => $idAuteur, 'cree' => $data['maj']]);
            return $keep;
        }

        $oldRank = self::RANG[$old['niveau'] ?? 'faible'];
        $changed = $old['hash_contenu'] !== $hash;
        // Texte adouci après coup : le signalement garde sa priorité d'origine, une personne doit d'abord le relire.
        if ($changed && $oldRank > 0 && self::RANG[$niveau] <= $oldRank) {
            $stmt = $this->db->prepare('UPDATE signalement SET analyse_ok = 1, contenu_modifie = 1, updated_at = :maj WHERE id_signalement = :id');
            $stmt->execute(['maj' => $data['maj'], 'id' => (int) $old['id_signalement']]);
            return false;
        }

        $raised = self::RANG[$niveau] > $oldRank;
        $stmt = $this->db->prepare(
            'UPDATE signalement SET analyse_ok = 1, score = :score, niveau = :niveau, confiance = :confiance, emotions = :emotions,
                    expressions = :expressions, detail = :detail, source = :source, hash_contenu = :hash, contenu_modifie = 0,
                    statut = :statut, updated_at = :maj
             WHERE id_signalement = :id'
        );
        $stmt->execute($data + ['statut' => $raised ? 'nouveau' : $old['statut'], 'id' => (int) $old['id_signalement']]);
        return $raised;
    }

    /** L'analyse a échoué : on garde une trace pour pouvoir la relancer (un ancien résultat n'est pas effacé). */
    public function saveFailure(string $type, int $idTexte, int $idAuteur, string $contenu): void
    {
        $now = date('Y-m-d H:i:s');
        $old = $this->findByText($type, $idTexte);
        if ($old !== null) {
            $stmt = $this->db->prepare('UPDATE signalement SET analyse_ok = 0, updated_at = :maj WHERE id_signalement = :id');
            $stmt->execute(['maj' => $now, 'id' => (int) $old['id_signalement']]);
            return;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO signalement (type, ' . self::column($type) . ', id_auteur, analyse_ok, hash_contenu, created_at, updated_at)
             VALUES (:type, :texte, :auteur, 0, :hash, :cree, :maj)'
        );
        $stmt->execute(['type' => $type, 'texte' => $idTexte, 'auteur' => $idAuteur, 'hash' => hash('sha256', $contenu), 'cree' => $now, 'maj' => $now]);
    }

    /** Après une suppression de commentaire ou de blog : on efface les citations et les analyses devenues inutiles. */
    public function purgeOrphans(): void
    {
        try {
            $this->db->exec("DELETE FROM signalement WHERE id_commentaire IS NULL AND id_blog IS NULL AND (niveau IS NULL OR niveau = 'faible')");
            $this->db->exec('UPDATE signalement SET expressions = NULL WHERE id_commentaire IS NULL AND id_blog IS NULL AND expressions IS NOT NULL');
        } catch (Throwable $e) {
            error_log('[VIE] Signalements : ' . $e->getMessage());
        }
    }

    // ---------- Lecture ----------

    private function findByText(string $type, int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id_signalement, niveau, statut, hash_contenu FROM signalement WHERE ' . self::column($type) . ' = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    private const SELECT = 'SELECT s.*, c.contenu AS texte_commentaire, b.contenu AS texte_blog,
                COALESCE(c.created_at, b.created_at) AS ecrit_le, COALESCE(b.id_blog, cb.id_blog) AS page_blog,
                COALESCE(b.titre, cb.titre) AS titre, COALESCE(b.statut, cb.statut) AS blog_statut,
                a.first_name, a.last_name, a.email, a.role AS auteur_role,
                m.first_name AS mod_first, m.last_name AS mod_last
         FROM signalement s
         JOIN users a ON a.id = s.id_auteur
         LEFT JOIN commentaire c ON c.id_commentaire = s.id_commentaire
         LEFT JOIN blog cb ON cb.id_blog = c.id_blog
         LEFT JOIN blog b ON b.id_blog = s.id_blog
         LEFT JOIN users m ON m.id = s.id_moderateur';

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.id_signalement = :id AND ' . self::SIGNALE . ' LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::withText($row) : null;
    }

    /** Ajoute « contenu » : le texte analysé, ou null s'il a été supprimé. */
    private static function withText(array $row): array
    {
        $row['contenu'] = $row['type'] === 'blog'
            ? ($row['texte_blog'] !== null ? self::blogText((string) $row['titre'], $row['texte_blog']) : null)
            : $row['texte_commentaire'];
        return $row;
    }

    /** $filters : niveau, statut (« ouverts » = nouveau + pris en charge), q (auteur ou texte). Les plus prioritaires d'abord. */
    public function search(array $filters, int $limit, int $offset): array
    {
        $params = [];
        $stmt = $this->db->prepare(
            self::SELECT . $this->where($filters, $params)
            . " ORDER BY (s.statut IN ('nouveau','en_cours')) DESC, s.score DESC, s.created_at ASC, s.id_signalement ASC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, 'withText'], $stmt->fetchAll());
    }

    public function count(array $filters): int
    {
        $params = [];
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM signalement s JOIN users a ON a.id = s.id_auteur
             LEFT JOIN commentaire c ON c.id_commentaire = s.id_commentaire
             LEFT JOIN blog b ON b.id_blog = s.id_blog' . $this->where($filters, $params)
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function where(array $filters, array &$params): string
    {
        $sql = ' WHERE ' . self::SIGNALE;
        if (($filters['niveau'] ?? '') !== '') {
            $sql .= ' AND s.niveau = :niveau';
            $params['niveau'] = $filters['niveau'];
        }
        $statut = $filters['statut'] ?? '';
        if ($statut === 'ouverts') {
            $sql .= " AND s.statut IN ('nouveau','en_cours')";
        } elseif ($statut !== '') {
            $sql .= ' AND s.statut = :statut';
            $params['statut'] = $statut;
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $params['q_nom'] = $like;
            $params['q_texte'] = $like;
            $params['q_titre'] = $like;
            $params['q_blog'] = $like;
            $sql .= " AND (CONCAT(a.first_name, ' ', a.last_name) LIKE :q_nom OR c.contenu LIKE :q_texte OR b.titre LIKE :q_titre OR b.contenu LIKE :q_blog)";
        }
        return $sql;
    }

    /** @return array{urgent:int,eleve:int,moyen:int,en_cours:int} signalements nouveaux par niveau + dossiers pris en charge */
    public function stats(): array
    {
        $out = ['urgent' => 0, 'eleve' => 0, 'moyen' => 0, 'en_cours' => 0];
        $rows = $this->db->query(
            'SELECT s.niveau, s.statut, COUNT(*) AS n FROM signalement s WHERE ' . self::SIGNALE . " AND s.statut IN ('nouveau','en_cours') GROUP BY s.niveau, s.statut"
        )->fetchAll();
        foreach ($rows as $row) {
            $out[$row['statut'] === 'en_cours' ? 'en_cours' : $row['niveau']] += (int) $row['n'];
        }
        return $out;
    }

    /** Signalements moyens ou plus du même auteur ces derniers jours (la répétition augmente la priorité). */
    public function countRecentByAuthor(int $idAuteur, string $exceptType, int $exceptId, int $days): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM signalement s WHERE s.id_auteur = :auteur AND ' . self::SIGNALE . "
             AND s.statut <> 'sans_suite' AND s.created_at >= :depuis AND NOT (s.type = :type AND COALESCE(s.id_commentaire, s.id_blog, 0) = :sauf)"
        );
        $stmt->execute(['auteur' => $idAuteur, 'depuis' => date('Y-m-d H:i:s', time() - $days * 86400), 'type' => $exceptType, 'sauf' => $exceptId]);
        return (int) $stmt->fetchColumn();
    }

    // ---------- Textes pas encore analysés (écrits avant l'installation, ou échecs) ----------

    private const PENDING_COMMENTS = ' FROM commentaire t LEFT JOIN signalement s ON s.id_commentaire = t.id_commentaire
         WHERE (s.id_signalement IS NULL OR s.analyse_ok = 0)';
    private const PENDING_BLOGS = ' FROM blog t LEFT JOIN signalement s ON s.id_blog = t.id_blog
         WHERE (s.id_signalement IS NULL OR s.analyse_ok = 0)';

    public function countPending(): int
    {
        return (int) $this->db->query('SELECT COUNT(*)' . self::PENDING_COMMENTS)->fetchColumn()
            + (int) $this->db->query('SELECT COUNT(*)' . self::PENDING_BLOGS)->fetchColumn();
    }

    /** Les plus récents d'abord. @return array<int,array{type:string,id:int,id_auteur:int,texte:string,date:string}> */
    public function findPending(int $limit): array
    {
        $out = [];
        foreach ([
            'commentaire' => "SELECT t.id_commentaire AS id, t.id_auteur, '' AS titre, t.contenu, t.created_at" . self::PENDING_COMMENTS,
            'blog' => 'SELECT t.id_blog AS id, t.id_auteur, t.titre, t.contenu, t.created_at' . self::PENDING_BLOGS,
        ] as $type => $sql) {
            $stmt = $this->db->prepare($sql . ' ORDER BY t.created_at DESC LIMIT :limit');
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) {
                $out[] = [
                    'type' => $type,
                    'id' => (int) $row['id'],
                    'id_auteur' => (int) $row['id_auteur'],
                    'texte' => $type === 'blog' ? self::blogText($row['titre'], $row['contenu']) : $row['contenu'],
                    'date' => (string) $row['created_at'],
                ];
            }
        }
        usort($out, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);
        return array_slice($out, 0, $limit);
    }

    // ---------- Suivi ----------

    public function updateFollowUp(int $id, string $statut, ?string $note, int $idModerateur): void
    {
        $stmt = $this->db->prepare(
            'UPDATE signalement SET statut = :statut, note = :note, id_moderateur = :moderateur, updated_at = :maj WHERE id_signalement = :id'
        );
        $stmt->execute(['statut' => $statut, 'note' => $note, 'moderateur' => $idModerateur, 'maj' => date('Y-m-d H:i:s'), 'id' => $id]);
    }

    // ---------- Habilitations ----------

    public function canAccess(int $userId, string $role): bool
    {
        if ($role === 'admin') {
            return true;
        }
        if ($role !== 'medecin') {
            return false;
        }
        $stmt = $this->db->prepare('SELECT 1 FROM habilitation_signalement WHERE id_user = :id');
        $stmt->execute(['id' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Médecins actifs, avec leur habilitation éventuelle. */
    public function doctors(): array
    {
        return $this->db->query(
            "SELECT u.id, u.first_name, u.last_name, u.speciality, CASE WHEN h.id_user IS NULL THEN 0 ELSE 1 END AS habilite
             FROM users u LEFT JOIN habilitation_signalement h ON h.id_user = u.id
             WHERE u.role = 'medecin' AND u.status = 'active' ORDER BY u.last_name, u.first_name"
        )->fetchAll();
    }

    public function setAccess(int $userId, bool $allowed): bool
    {
        $stmt = $this->db->prepare('DELETE FROM habilitation_signalement WHERE id_user = :id');
        $stmt->execute(['id' => $userId]);
        if (!$allowed) {
            return true;
        }
        $stmt = $this->db->prepare(
            "INSERT INTO habilitation_signalement (id_user, created_at) SELECT id, :cree FROM users WHERE id = :id AND role = 'medecin' AND status = 'active'"
        );
        $stmt->execute(['cree' => date('Y-m-d H:i:s'), 'id' => $userId]);
        return $stmt->rowCount() === 1;
    }

    /** Adresses à prévenir : administrateurs et médecins habilités, comptes actifs. @return string[] */
    public function recipients(): array
    {
        return $this->db->query(
            "SELECT u.email FROM users u LEFT JOIN habilitation_signalement h ON h.id_user = u.id
             WHERE u.status = 'active' AND (u.role = 'admin' OR (u.role = 'medecin' AND h.id_user IS NOT NULL))"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Pastille du menu : nombre de nouveaux signalements, ou null si la personne n'y a pas accès. */
    public static function badgeFor(int $userId, string $role): ?int
    {
        if (!in_array($role, ['admin', 'medecin'], true)) {
            return null;
        }
        try {
            $model = new self();
            return $model->canAccess($userId, $role) ? $model->count(['statut' => 'nouveau']) : null;
        } catch (Throwable $e) {
            return $role === 'admin' ? 0 : null; // l'administrateur garde le lien : la page explique quel fichier SQL importer
        }
    }
}
