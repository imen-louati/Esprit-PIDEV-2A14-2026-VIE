<?php

namespace App\Services;

use PDO;

/**
 * Intégration Google Calendar pour VIE (OAuth2 + API REST, sans Composer).
 *
 * Principes :
 *  - les jetons sont chiffrés en base (AES-256-GCM) ;
 *  - Google ne reçoit jamais le motif médical ni de noms : titre générique ;
 *  - la synchronisation ne bloque jamais l'application : toute erreur est enregistrée, jamais propagée ;
 *  - chaque utilisateur (patient, médecin) a son propre événement dans son propre agenda.
 */
final class GoogleCalendarService
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';
    private const API = 'https://www.googleapis.com/calendar/v3';
    private const SCOPES = 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/calendar.freebusy';
    private const TZ = 'Africa/Tunis';

    private PDO $db;
    private array $root;
    private array $cfg;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->root = require __DIR__ . '/../../config.php';
        $g = $this->root['google'] ?? [];
        $this->cfg = is_array($g) ? $g : [];
    }

    /* ------------------------------ configuration ------------------------------ */

    public function enabled(): bool
    {
        return !empty($this->cfg['client_id']) && !empty($this->cfg['client_secret']);
    }

    private function baseUrl(): string
    {
        if (!empty($this->root['app_url'])) {
            return rtrim((string) $this->root['app_url'], '/');
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        return $scheme . '://' . $host . $dir;
    }

    public function redirectUri(): string
    {
        if (!empty($this->cfg['redirect_uri'])) {
            return (string) $this->cfg['redirect_uri'];
        }
        return $this->baseUrl() . '/index.php?page=google-callback';
    }

    /* --------------------------------- OAuth2 ---------------------------------- */

    public function authUrl(string $state): string
    {
        return self::AUTH_URL . '?' . http_build_query([
            'client_id' => $this->cfg['client_id'],
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    /** Échange le code d'autorisation contre des jetons. */
    public function exchangeCode(string $code): array
    {
        [$status, $data] = $this->http('POST', self::TOKEN_URL, ['Content-Type: application/x-www-form-urlencoded'], http_build_query([
            'code' => $code,
            'client_id' => $this->cfg['client_id'],
            'client_secret' => $this->cfg['client_secret'],
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]));
        if ($status !== 200 || empty($data['access_token'])) {
            $reason = (string) ($data['error_description'] ?? $data['error'] ?? 'HTTP ' . $status);
            throw new \RuntimeException('Google a refusé l\'échange du code (' . $reason . ').');
        }
        if (strpos((string) ($data['scope'] ?? ''), 'calendar.events') === false) {
            throw new \RuntimeException('Autorisation incomplète : l\'accès aux événements du calendrier doit être accordé.');
        }
        return $data;
    }

    public function saveTokens(int $userId, array $tokens): void
    {
        $existing = $this->account($userId);
        $refresh = $tokens['refresh_token'] ?? ($existing ? $this->decrypt((string) $existing['refresh_token_enc']) : null);
        if (!$refresh) {
            throw new \RuntimeException('Google n\'a pas fourni de jeton de rafraîchissement. Réessayez la connexion.');
        }
        $expires = date('Y-m-d H:i:s', time() + (int) ($tokens['expires_in'] ?? 3600));

        if ($existing) {
            $stmt = $this->db->prepare('UPDATE google_accounts SET access_token_enc = :a, refresh_token_enc = :r, expires_at = :e, connected_at = NOW() WHERE user_id = :u');
        } else {
            $stmt = $this->db->prepare('INSERT INTO google_accounts (user_id, access_token_enc, refresh_token_enc, expires_at) VALUES (:u, :a, :r, :e)');
        }
        $stmt->execute([
            'u' => $userId,
            'a' => $this->encrypt((string) $tokens['access_token']),
            'r' => $this->encrypt((string) $refresh),
            'e' => $expires,
        ]);
    }

    private function account(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM google_accounts WHERE user_id = :u LIMIT 1');
            $stmt->execute(['u' => $userId]);
            return $stmt->fetch() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function isConnected(int $userId): bool
    {
        return $this->account($userId) !== null;
    }

    public function connectedSince(int $userId): ?string
    {
        $a = $this->account($userId);
        return $a ? (string) $a['connected_at'] : null;
    }

    /** Jeton d'accès valide (rafraîchi si besoin). Retourne null si le compte doit être reconnecté. */
    private function accessToken(int $userId): ?string
    {
        $row = $this->account($userId);
        if ($row === null) {
            return null;
        }
        $access = $this->decrypt((string) $row['access_token_enc']);
        $refresh = $this->decrypt((string) $row['refresh_token_enc']);
        if ($access === null || $refresh === null) {
            $this->forgetAccount($userId);
            return null;
        }
        if (strtotime((string) $row['expires_at']) > time() + 60) {
            return $access;
        }

        [$status, $data] = $this->http('POST', self::TOKEN_URL, ['Content-Type: application/x-www-form-urlencoded'], http_build_query([
            'client_id' => $this->cfg['client_id'],
            'client_secret' => $this->cfg['client_secret'],
            'refresh_token' => $refresh,
            'grant_type' => 'refresh_token',
        ]));

        if ($status === 200 && !empty($data['access_token'])) {
            $stmt = $this->db->prepare('UPDATE google_accounts SET access_token_enc = :a, expires_at = :e WHERE user_id = :u');
            $stmt->execute([
                'a' => $this->encrypt((string) $data['access_token']),
                'e' => date('Y-m-d H:i:s', time() + (int) ($data['expires_in'] ?? 3600)),
                'u' => $userId,
            ]);
            return (string) $data['access_token'];
        }
        if (($data['error'] ?? '') === 'invalid_grant') {
            // Autorisation révoquée ou expirée (7 jours en mode « Test ») : il faut reconnecter.
            $this->forgetAccount($userId);
            return null;
        }
        throw new \RuntimeException('Rafraîchissement du jeton Google impossible (HTTP ' . $status . ').');
    }

    private function forgetAccount(int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM google_accounts WHERE user_id = :u');
        $stmt->execute(['u' => $userId]);
    }

    public function disconnect(int $userId): void
    {
        $row = $this->account($userId);
        if ($row !== null) {
            $refresh = $this->decrypt((string) $row['refresh_token_enc']);
            if ($refresh !== null) {
                try {
                    $this->http('POST', self::REVOKE_URL, ['Content-Type: application/x-www-form-urlencoded'], http_build_query(['token' => $refresh]));
                } catch (\Throwable $e) {
                    error_log('Google revoke failed: ' . $e->getMessage());
                }
            }
        }
        $this->forgetAccount($userId);
        $stmt = $this->db->prepare('DELETE FROM calendar_events WHERE user_id = :u');
        $stmt->execute(['u' => $userId]);
    }

    /* ------------------------------ disponibilités ------------------------------ */

    /** true = occupé, false = libre, null = inconnu (non connecté ou erreur : on ne bloque jamais). */
    public function isBusy(int $userId, \DateTimeImmutable $start, \DateTimeImmutable $end): ?bool
    {
        try {
            $token = $this->accessToken($userId);
            if ($token === null) {
                return null;
            }
            [$status, $data] = $this->api('POST', '/freeBusy', $token, [
                'timeMin' => $start->format('c'),
                'timeMax' => $end->format('c'),
                'timeZone' => self::TZ,
                'items' => [['id' => 'primary']],
            ]);
            if ($status !== 200 || !is_array($data)) {
                return null;
            }
            return !empty($data['calendars']['primary']['busy']);
        } catch (\Throwable $e) {
            error_log('Google freeBusy failed: ' . $e->getMessage());
            return null;
        }
    }

    /* ------------------------------- synchronisation ------------------------------ */

    /**
     * Aligne l'agenda Google sur l'état du rendez-vous.
     * confirmed -> créer/mettre à jour ; cancelled/declined -> supprimer ; autres -> rien.
     *
     * @return array{synced: int, removed: int, errors: int}
     */
    public function syncAppointment(int $appointmentId, ?int $onlyUser = null): array
    {
        $result = ['synced' => 0, 'removed' => 0, 'errors' => 0];

        $stmt = $this->db->prepare('SELECT * FROM appointments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $appointmentId]);
        $appt = $stmt->fetch();
        if (!$appt) {
            return $result;
        }

        foreach ([(int) $appt['patient_id'], (int) $appt['doctor_id']] as $uid) {
            if ($onlyUser !== null && $uid !== $onlyUser) {
                continue;
            }
            if (!$this->isConnected($uid)) {
                continue;
            }
            $stmt = $this->db->prepare('SELECT * FROM calendar_events WHERE appointment_id = :a AND user_id = :u LIMIT 1');
            $stmt->execute(['a' => $appointmentId, 'u' => $uid]);
            $existing = $stmt->fetch() ?: null;
            $eventId = $existing['google_event_id'] ?? null;

            try {
                $token = $this->accessToken($uid);
                if ($token === null) {
                    throw new \RuntimeException('Compte Google déconnecté : reconnectez-vous.');
                }

                if ($appt['status'] === 'confirmed') {
                    $eventId = $this->upsertEvent($token, $appt, $eventId);
                    $this->saveRow($appointmentId, $uid, $eventId, 'synced', null);
                    $result['synced']++;
                } elseif (in_array($appt['status'], ['cancelled', 'declined'], true) && $eventId) {
                    [$status] = $this->api('DELETE', '/calendars/primary/events/' . rawurlencode($eventId) . '?sendUpdates=none', $token);
                    if (!in_array($status, [200, 204, 404, 410], true)) {
                        throw new \RuntimeException('Suppression refusée par Google (HTTP ' . $status . ').');
                    }
                    $this->saveRow($appointmentId, $uid, null, 'removed', null);
                    $result['removed']++;
                }
            } catch (\Throwable $e) {
                error_log('Google sync failed (appt ' . $appointmentId . ', user ' . $uid . '): ' . $e->getMessage());
                $this->saveRow($appointmentId, $uid, $eventId, 'error', mb_substr($e->getMessage(), 0, 250));
                $result['errors']++;
            }
        }
        return $result;
    }

    /** Resynchronise tous les rendez-vous à venir d'un utilisateur (après connexion ou bouton « Resynchroniser »). */
    public function syncAllForUser(int $userId): array
    {
        $total = ['synced' => 0, 'removed' => 0, 'errors' => 0];

        $stmt = $this->db->prepare("SELECT id FROM appointments
            WHERE (patient_id = :a OR doctor_id = :b) AND status = 'confirmed' AND starts_at >= (NOW() - INTERVAL 1 DAY)");
        $stmt->execute(['a' => $userId, 'b' => $userId]);
        $ids = array_map('intval', array_column($stmt->fetchAll(), 'id'));

        $stmt = $this->db->prepare("SELECT a.id FROM appointments a
            JOIN calendar_events ce ON ce.appointment_id = a.id AND ce.user_id = :u
            WHERE a.status IN ('cancelled','declined') AND ce.google_event_id IS NOT NULL");
        $stmt->execute(['u' => $userId]);
        $ids = array_unique(array_merge($ids, array_map('intval', array_column($stmt->fetchAll(), 'id'))));

        foreach ($ids as $id) {
            $r = $this->syncAppointment($id, $userId);
            foreach ($total as $k => $_) {
                $total[$k] += $r[$k];
            }
        }
        return $total;
    }

    private function upsertEvent(string $token, array $appt, ?string $eventId): string
    {
        $payload = $this->buildEvent($appt);

        if ($eventId) {
            [$status, $data] = $this->api('PATCH', '/calendars/primary/events/' . rawurlencode($eventId) . '?sendUpdates=none', $token, $payload);
            if ($status >= 200 && $status < 300 && !empty($data['id'])) {
                return (string) $data['id'];
            }
            if (!in_array($status, [404, 410], true)) {
                throw new \RuntimeException($this->apiError($status, $data));
            }
            // Événement supprimé côté Google : on le recrée.
        }

        [$status, $data] = $this->api('POST', '/calendars/primary/events?sendUpdates=none', $token, $payload);
        if ($status < 200 || $status >= 300 || empty($data['id'])) {
            throw new \RuntimeException($this->apiError($status, $data));
        }
        return (string) $data['id'];
    }

    /** Événement volontairement générique : ni motif, ni nom, ni spécialité chez Google. */
    private function buildEvent(array $appt): array
    {
        $start = new \DateTimeImmutable((string) $appt['starts_at']);
        $end = $start->modify('+' . (int) $appt['duration_minutes'] . ' minutes');
        $remote = $appt['mode'] === 'teleconsultation' && !empty($appt['meeting_url']);

        $description = "Rendez-vous géré sur VIE.\n"
            . 'Mode : ' . ($appt['mode'] === 'teleconsultation' ? 'téléconsultation' : 'en cabinet') . "\n"
            . ($remote ? 'Visioconférence : ' . $appt['meeting_url'] . "\n" : '')
            . 'Détails : ' . $this->baseUrl() . '/index.php?page=appointments';

        $event = [
            'summary' => 'Consultation médicale (VIE)',
            'description' => $description,
            'start' => ['dateTime' => $start->format('Y-m-d\TH:i:s'), 'timeZone' => self::TZ],
            'end' => ['dateTime' => $end->format('Y-m-d\TH:i:s'), 'timeZone' => self::TZ],
            'reminders' => [
                'useDefault' => false,
                'overrides' => [
                    ['method' => 'popup', 'minutes' => 1440],
                    ['method' => 'popup', 'minutes' => 60],
                ],
            ],
            'extendedProperties' => ['private' => ['vie_appointment_id' => (string) $appt['id']]],
        ];
        if ($remote) {
            $event['location'] = (string) $appt['meeting_url'];
        }
        return $event;
    }

    private function saveRow(int $appointmentId, int $userId, ?string $eventId, string $status, ?string $error): void
    {
        $stmt = $this->db->prepare('INSERT INTO calendar_events (appointment_id, user_id, google_event_id, sync_status, last_error, synced_at)
            VALUES (:a, :u, :e, :s, :l, NOW())
            ON DUPLICATE KEY UPDATE google_event_id = :e2, sync_status = :s2, last_error = :l2, synced_at = NOW()');
        $stmt->execute([
            'a' => $appointmentId, 'u' => $userId, 'e' => $eventId, 's' => $status, 'l' => $error,
            'e2' => $eventId, 's2' => $status, 'l2' => $error,
        ]);
    }

    /* ---------------------------------- HTTP ---------------------------------- */

    private function api(string $method, string $path, string $token, ?array $body = null): array
    {
        return $this->http(
            $method,
            self::API . $path,
            ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
            $body === null ? null : json_encode($body)
        );
    }

    private function apiError(int $status, ?array $data): string
    {
        return 'Google HTTP ' . $status . ': ' . (string) ($data['error']['message'] ?? 'erreur inconnue');
    }

    /** @return array{0: int, 1: ?array} */
    private function http(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('L\'extension PHP cURL est désactivée.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('Réseau : ' . $error);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = json_decode((string) $response, true);
        return [$status, is_array($data) ? $data : null];
    }

    /* ---------------------------- chiffrement des jetons ---------------------------- */

    private function key(): string
    {
        $secret = (string) ($this->root['app_key'] ?? '');
        if ($secret === '') {
            $secret = (string) ($this->cfg['client_secret'] ?? '') . '|vie-google-tokens';
        }
        return hash('sha256', $secret, true);
    }

    private function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Chiffrement impossible (extension openssl).');
        }
        return base64_encode($iv . $tag . $cipher);
    }

    private function decrypt(string $encoded): ?string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? null : $plain;
    }
}
