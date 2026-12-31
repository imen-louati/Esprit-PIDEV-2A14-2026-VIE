<?php

namespace App\Core;

/**
 * Métier « Traduction automatique des publications » (français, arabe, anglais).
 * Fournisseurs : DeepL (API v2) et Google Cloud Translation (API v2). Mode 'auto' = DeepL puis Google en secours.
 * Les clés viennent de config.php / config.local.php / variables d'environnement, jamais du navigateur.
 */
final class TranslationService
{
    public const LANGUAGES = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];
    private const DEEPL_TARGET = ['fr' => 'FR', 'ar' => 'AR', 'en' => 'EN-GB'];

    private array $cfg;

    public function __construct(?array $config = null)
    {
        $this->cfg = $config ?? (require __DIR__ . '/../../config.php')['ia']['translation'];
    }

    public function isConfigured(): bool
    {
        return $this->providers() !== [];
    }

    /**
     * @param string[] $texts textes à traduire (titre, contenu...)
     * @return array{textes:string[],source:string,fournisseur:string}
     * @throws ApiException
     */
    public function translate(array $texts, string $target): array
    {
        if (!isset(self::LANGUAGES[$target])) {
            throw new ApiException('Langue non prise en charge.');
        }
        $providers = $this->providers();
        if ($providers === []) {
            throw ApiException::notConfigured('La traduction');
        }

        $last = null;
        foreach ($providers as $provider) {
            try {
                return $provider === 'deepl' ? $this->deepl($texts, $target) : $this->google($texts, $target);
            } catch (ApiException $e) {
                $last = $e;
            }
        }
        throw $last ?? ApiException::unavailable('La traduction');
    }

    /** @return string[] */
    private function providers(): array
    {
        $wanted = (string) ($this->cfg['provider'] ?? 'auto');
        $out = [];
        if (in_array($wanted, ['auto', 'deepl'], true) && ($this->cfg['deepl_key'] ?? '') !== '') {
            $out[] = 'deepl';
        }
        if (in_array($wanted, ['auto', 'google'], true) && ($this->cfg['google_key'] ?? '') !== '') {
            $out[] = 'google';
        }
        return $out;
    }

    private function deepl(array $texts, string $target): array
    {
        [$code, $json] = HttpClient::postJson(
            (string) $this->cfg['deepl_url'],
            ['text' => array_values($texts), 'target_lang' => self::DEEPL_TARGET[$target]],
            ['Authorization: DeepL-Auth-Key ' . $this->cfg['deepl_key']],
            (int) ($this->cfg['timeout'] ?? 15)
        );

        $items = $json['translations'] ?? null;
        if ($code !== 200 || !is_array($items) || count($items) !== count($texts)) {
            throw ApiException::unavailable('DeepL', 'HTTP ' . $code . ' ' . json_encode($json));
        }

        return [
            'textes' => array_map(static fn (array $t): string => (string) ($t['text'] ?? ''), $items),
            'source' => strtolower(substr((string) ($items[0]['detected_source_language'] ?? ''), 0, 2)),
            'fournisseur' => 'DeepL',
        ];
    }

    private function google(array $texts, string $target): array
    {
        [$code, $json] = HttpClient::postJson(
            (string) $this->cfg['google_url'],
            ['q' => array_values($texts), 'target' => $target, 'format' => 'text'],
            ['X-goog-api-key: ' . $this->cfg['google_key']],
            (int) ($this->cfg['timeout'] ?? 15)
        );

        $items = $json['data']['translations'] ?? null;
        if ($code !== 200 || !is_array($items) || count($items) !== count($texts)) {
            throw ApiException::unavailable('Google Traduction', 'HTTP ' . $code . ' ' . json_encode($json));
        }

        return [
            'textes' => array_map(static fn (array $t): string => (string) ($t['translatedText'] ?? ''), $items),
            'source' => strtolower(substr((string) ($items[0]['detectedSourceLanguage'] ?? ''), 0, 2)),
            'fournisseur' => 'Google',
        ];
    }
}
