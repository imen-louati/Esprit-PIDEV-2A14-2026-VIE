<?php

namespace App\Core\Chatbot;

/**
 * Client minimal pour l'API OpenRouter (compatible OpenAI « chat/completions »).
 * Utilise le modèle gratuit défini dans config.php (« openrouter/free » par défaut).
 * La clé d'API reste côté serveur : le navigateur ne la voit jamais.
 */
final class LlmClient
{
    private array $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    public function available(): bool
    {
        return trim((string) ($this->cfg['api_key'] ?? '')) !== '' && (function_exists('curl_init') || filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN));
    }

    /**
     * @param array<int,array{role:string,content:string}> $messages
     * @throws \RuntimeException
     */
    public function complete(array $messages): array
    {
        $attempts = max(1, (int) ($this->cfg['attempts'] ?? 2));
        $last = 'unknown';
        for ($i = 0; $i < $attempts; $i++) {
            try {
                return $this->once($messages);
            } catch (\RuntimeException $e) {
                $last = $e->getMessage();
                // Quota atteint ou authentification refusée : inutile de réessayer.
                if (str_starts_with($last, 'http_401') || str_starts_with($last, 'http_402') || str_starts_with($last, 'http_403')) {
                    break;
                }
                usleep(350000);
            }
        }
        throw new \RuntimeException($last);
    }

    private function once(array $messages): array
    {
        $payload = [
            'model' => (string) ($this->cfg['model'] ?? 'openrouter/free'),
            'messages' => $messages,
            'max_tokens' => (int) ($this->cfg['max_tokens'] ?? 700),
            'temperature' => (float) ($this->cfg['temperature'] ?? 0.3),
        ];

        $url = (string) ($this->cfg['endpoint'] ?? 'https://openrouter.ai/api/v1/chat/completions');
        $headers = [
            'Authorization: Bearer ' . trim((string) $this->cfg['api_key']),
            'Content-Type: application/json',
            'HTTP-Referer: ' . (string) ($this->cfg['site_url'] ?? ''),
            'X-Title: ' . (string) ($this->cfg['site_title'] ?? 'VIE'),
        ];
        $postFields = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timeout = (int) ($this->cfg['timeout'] ?? 30);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => $postFields,
            ]);
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $err = curl_error($ch);
            curl_close($ch);
        } else {
            // Repli sans l'extension curl (certaines configurations XAMPP/WAMP).
            $context = stream_context_create(['http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $postFields,
                'timeout' => $timeout,
                'ignore_errors' => true,
            ]]);
            $body = @file_get_contents($url, false, $context);
            $status = 0;
            foreach ($http_response_header ?? [] as $h) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                    $status = (int) $m[1];
                }
            }
            $err = $body === false ? 'stream request failed' : '';
        }

        if ($body === false) {
            throw new \RuntimeException('network: ' . $err);
        }
        $json = json_decode((string) $body, true);
        if ($status !== 200 || !is_array($json)) {
            $detail = is_array($json) ? (string) ($json['error']['message'] ?? '') : '';
            throw new \RuntimeException('http_' . $status . ($detail !== '' ? ': ' . mb_substr($detail, 0, 160) : ''));
        }
        if (isset($json['error'])) {
            throw new \RuntimeException('api_error: ' . mb_substr((string) ($json['error']['message'] ?? ''), 0, 160));
        }

        $text = trim((string) ($json['choices'][0]['message']['content'] ?? ''));
        // Certains modèles « raisonnement » laissent <think>…</think> dans le texte.
        $text = trim((string) preg_replace('#<think>.*?</think>#s', '', $text));
        if ($text === '') {
            throw new \RuntimeException('empty_response');
        }
        return ['text' => $text, 'model' => (string) ($json['model'] ?? $payload['model'])];
    }
}
