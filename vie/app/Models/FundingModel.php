<?php

namespace App\Models;

use PDO;

final class FundingModel
{
    private const EVENT_COLUMNS = 'e.id, e.titre, e.type, e.description, e.event_date, e.lieu, e.centre_id, e.goal_amount, e.capacite, e.status, e.created_by, e.created_at,
        c.nom AS centre_nom, c.ville AS centre_ville,
        COALESCE((SELECT SUM(d.montant) FROM dons d WHERE d.evenement_id = e.id AND d.status = \'confirmed\'), 0) AS collected,
        (SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id) AS registered';

    public static function upcomingEvents(PDO $db, int $limit = 5): array
    {
        $stmt = $db->prepare(
            'SELECT ' . self::EVENT_COLUMNS . ' FROM evenements e
             LEFT JOIN centres c ON c.id = e.centre_id
             WHERE e.status = \'published\' AND e.event_date >= NOW()
             ORDER BY e.event_date ASC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function pastEvents(PDO $db, int $limit = 5): array
    {
        $stmt = $db->prepare(
            'SELECT ' . self::EVENT_COLUMNS . ' FROM evenements e
             LEFT JOIN centres c ON c.id = e.centre_id
             WHERE e.status = \'published\' AND e.event_date < NOW()
             ORDER BY e.event_date DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Événements publiés à venir, avec recherche texte et filtre de type facultatifs. */
    public static function searchUpcoming(PDO $db, string $q, string $type, int $limit = 20): array
    {
        $sql = 'SELECT ' . self::EVENT_COLUMNS . ' FROM evenements e
                LEFT JOIN centres c ON c.id = e.centre_id
                WHERE e.status = \'published\' AND e.event_date >= NOW()';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (e.titre LIKE :q_titre OR e.lieu LIKE :q_lieu OR e.description LIKE :q_desc)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params['q_titre'] = $like;
            $params['q_lieu'] = $like;
            $params['q_desc'] = $like;
        }
        if ($type !== '') {
            $sql .= ' AND e.type = :type';
            $params['type'] = $type;
        }
        $sql .= ' ORDER BY e.event_date ASC LIMIT :limit';
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Identifiants des événements auxquels l'utilisateur est inscrit. */
    public static function registeredEventIds(PDO $db, int $userId): array
    {
        $stmt = $db->prepare('SELECT evenement_id FROM inscriptions WHERE user_id = :id');
        $stmt->execute(['id' => $userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function isRegistered(PDO $db, int $eventId, int $userId): bool
    {
        $stmt = $db->prepare('SELECT 1 FROM inscriptions WHERE evenement_id = :e AND user_id = :u LIMIT 1');
        $stmt->execute(['e' => $eventId, 'u' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Prochains événements publiés auxquels l'utilisateur est inscrit. */
    public static function myRegistrations(PDO $db, int $userId, int $limit = 10): array
    {
        $stmt = $db->prepare(
            'SELECT e.id, e.titre, e.type, e.event_date, e.lieu, i.created_at AS registered_at
             FROM inscriptions i INNER JOIN evenements e ON e.id = i.evenement_id
             WHERE i.user_id = :id AND e.status = \'published\' AND e.event_date >= NOW()
             ORDER BY e.event_date ASC LIMIT :limit'
        );
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Liste complète des inscrits (usage admin uniquement). */
    public static function participants(PDO $db, int $eventId): array
    {
        $stmt = $db->prepare(
            'SELECT i.id, i.created_at, u.id AS user_id, u.first_name, u.last_name, u.email, u.phone, u.role
             FROM inscriptions i INNER JOIN users u ON u.id = i.user_id
             WHERE i.evenement_id = :id ORDER BY i.id ASC'
        );
        $stmt->execute(['id' => $eventId]);
        return $stmt->fetchAll();
    }

    public static function findEvent(PDO $db, int $id): ?array
    {
        $stmt = $db->prepare(
            'SELECT ' . self::EVENT_COLUMNS . ' FROM evenements e
             LEFT JOIN centres c ON c.id = e.centre_id WHERE e.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findPublishedUpcomingEvent(PDO $db, int $id): ?array
    {
        $event = self::findEvent($db, $id);
        if ($event === null || $event['status'] !== 'published' || $event['event_date'] < date('Y-m-d H:i:s')) {
            return null;
        }
        return $event;
    }

    public static function activeSponsors(PDO $db, int $limit = 12): array
    {
        $stmt = $db->prepare(
            'SELECT s.id, s.nom, s.description, s.website,
                COALESCE((SELECT SUM(d.montant) FROM dons d WHERE d.sponsor_id = s.id AND d.status = \'confirmed\'), 0) AS total
             FROM sponsors s WHERE s.status = \'active\' ORDER BY s.nom ASC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function eventSponsors(PDO $db, int $eventId): array
    {
        $stmt = $db->prepare(
            'SELECT s.id, s.nom, s.website, SUM(d.montant) AS total
             FROM dons d INNER JOIN sponsors s ON s.id = d.sponsor_id
             WHERE d.evenement_id = :id AND d.status = \'confirmed\' AND s.status = \'active\'
             GROUP BY s.id, s.nom, s.website ORDER BY total DESC'
        );
        $stmt->execute(['id' => $eventId]);
        return $stmt->fetchAll();
    }

    public static function totalConfirmed(PDO $db): float
    {
        return (float) $db->query('SELECT COALESCE(SUM(montant), 0) FROM dons WHERE status = \'confirmed\'')->fetchColumn();
    }

    public static function eventsForSelect(PDO $db): array
    {
        return $db->query('SELECT id, titre, event_date FROM evenements WHERE status = \'published\' ORDER BY event_date DESC LIMIT 200')->fetchAll();
    }

    public static function centres(PDO $db): array
    {
        return $db->query('SELECT id, nom, ville FROM centres ORDER BY nom ASC LIMIT 200')->fetchAll();
    }

    public static function widgetData(PDO $db): array
    {
        try {
            return [
                'events' => self::upcomingEvents($db, 3),
                'sponsors' => self::activeSponsors($db, 6),
                'ready' => true,
            ];
        } catch (\Throwable $e) {
            error_log('Funding widget failed: ' . $e->getMessage());
            return ['events' => [], 'sponsors' => [], 'ready' => false];
        }
    }

    public static function publicData(): array
    {
        $empty = ['events' => [], 'sponsors' => [], 'ready' => false];
        try {
            $config = require __DIR__ . '/../../config.php';
            $d = $config['db'];
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $d['host'], $d['port'], $d['name']);
            $db = new PDO($dsn, $d['user'], $d['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3,
            ]);
            return self::widgetData($db);
        } catch (\Throwable $e) {
            error_log('Public funding data failed: ' . $e->getMessage());
            return $empty;
        }
    }
}
