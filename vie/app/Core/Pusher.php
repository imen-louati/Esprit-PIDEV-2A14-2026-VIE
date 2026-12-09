<?php

namespace App\Core;

/**
 * Client minimal de l'API Pusher Channels (REST), sans Composer.
 * Pusher ne transporte que des signaux : le contenu des messages reste dans MySQL.
 */
final class Pusher
{
    private static function config(): array
    {
        $config = require __DIR__ . '/../../config.php';
        $p = $config['pusher'] ?? [];
        return is_array($p) ? $p : [];
    }

    public static function enabled(): bool
    {
        $p = self::config();
        return !empty($p['app_id']) && !empty($p['key']) && !empty($p['secret']) && !empty($p['cluster']);
    }

    /** Données publiques pour le navigateur (jamais le secret). */
    public static function publicConfig(): array
    {
        $p = self::config();
        return [
            'enabled' => self::enabled(),
            'key' => (string) ($p['key'] ?? ''),
            'cluster' => (string) ($p['cluster'] ?? ''),
        ];
    }

    /** Signature d'autorisation d'un canal privé : "cle:hmac(socket_id:canal)". */
    public static function authSignature(string $socketId, string $channel): string
    {
        $p = self::config();
        return $p['key'] . ':' . hash_hmac('sha256', $socketId . ':' . $channel, (string) $p['secret']);
    }

    /** Publie un événement. N'échoue jamais bruyamment : la messagerie fonctionne sans Pusher. */
    public static function trigger(string $channel, string $event, array $data): bool
    {
        if (!self::enabled() || !function_exists('curl_init')) {
            return false;
        }
        $p = self::config();
        $body = json_encode(['name' => $event, 'channels' => [$channel], 'data' => json_encode($data)]);
        $path = '/apps/' . $p['app_id'] . '/events';
        $params = [
            'auth_key' => $p['key'],
            'auth_timestamp' => (string) time(),
            'auth_version' => '1.0',
            'body_md5' => md5($body),
        ];
        ksort($params);
        $query = http_build_query($params);
        $signature = hash_hmac('sha256', "POST\n" . $path . "\n" . $query, (string) $p['secret']);
        $url = 'https://api-' . $p['cluster'] . '.pusher.com' . $path . '?' . $query . '&auth_signature=' . $signature;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 3,
        ]);
        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            error_log('Pusher trigger failed: ' . curl_error($ch));
        } elseif ($code !== 200) {
            error_log('Pusher trigger HTTP ' . $code . ': ' . $response);
        }
        curl_close($ch);
        return $code === 200;
    }
}
