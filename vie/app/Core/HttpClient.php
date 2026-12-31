<?php

namespace App\Core;

/**
 * Petit client HTTP (cURL) pour les API JSON. Vérification TLS toujours active.
 */
final class HttpClient
{
    /**
     * @param string[] $headers ex. ['Authorization: DeepL-Auth-Key xxx']
     * @return array{0:int,1:?array} code HTTP et corps JSON décodé (null si illisible)
     */
    public static function postJson(string $url, array $payload, array $headers = [], int $timeout = 15): array
    {
        if (!function_exists('curl_init')) {
            throw ApiException::unavailable('Le service', 'extension PHP cURL absente');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw ApiException::unavailable('Le service', 'cURL : ' . $error);
        }

        $decoded = json_decode((string) $body, true);
        return [$code, is_array($decoded) ? $decoded : null];
    }
}
