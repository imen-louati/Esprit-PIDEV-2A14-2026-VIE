<?php

namespace App\Core;

/**
 * Métier « Lecture vocale des publications » : Google Cloud Text-to-Speech (REST v1, sortie MP3).
 * Le texte est coupé en morceaux de moins de 4 500 octets (limite Google : 5 000) aux fins de phrases,
 * puis les MP3 sont mis bout à bout. Le résultat est mis en cache sur disque (storage/audio) :
 * un blog donné n'est facturé qu'une seule fois, tant que son texte ne change pas.
 */
final class TextToSpeechService
{
    private const VOICES = ['fr' => 'fr-FR', 'ar' => 'ar-XA', 'en' => 'en-US'];
    private const CHUNK_BYTES = 4500;

    private array $cfg;
    private string $cacheDir;

    public function __construct(?array $config = null, ?string $cacheDir = null)
    {
        $this->cfg = $config ?? (require __DIR__ . '/../../config.php')['ia']['tts'];
        $this->cacheDir = $cacheDir ?? __DIR__ . '/../../storage/audio';
    }

    public function isConfigured(): bool
    {
        return ($this->cfg['google_key'] ?? '') !== '';
    }

    public static function supports(string $lang): bool
    {
        return isset(self::VOICES[$lang]);
    }

    /**
     * Chemin du fichier MP3 du blog (généré au besoin).
     * @throws ApiException
     */
    public function audioFile(int $blogId, string $lang, string $text): string
    {
        if (!self::supports($lang)) {
            throw new ApiException('Langue non prise en charge pour la lecture vocale.');
        }
        if (!$this->isConfigured()) {
            throw ApiException::notConfigured('La lecture vocale');
        }

        $file = $this->cacheDir . '/' . $blogId . '-' . $lang . '-' . substr(hash('sha256', $text), 0, 16) . '.mp3';
        if (is_file($file)) {
            return $file;
        }

        $mp3 = '';
        foreach ($this->chunks($text) as $chunk) {
            $mp3 .= $this->synthesize($chunk, $lang);
        }
        if ($mp3 === '') {
            throw ApiException::unavailable('La lecture vocale', 'audio vide');
        }

        if (!is_dir($this->cacheDir) && !mkdir($this->cacheDir, 0775, true) && !is_dir($this->cacheDir)) {
            throw ApiException::unavailable('La lecture vocale', 'dossier de cache impossible à créer');
        }
        // Les anciennes versions audio de ce blog (texte modifié) ne servent plus
        foreach (glob($this->cacheDir . '/' . $blogId . '-' . $lang . '-*.mp3') ?: [] as $old) {
            @unlink($old);
        }
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($tmp, $mp3) === false || !rename($tmp, $file)) {
            @unlink($tmp);
            throw ApiException::unavailable('La lecture vocale', 'écriture du cache impossible');
        }
        return $file;
    }

    /** Coupe aux fins de phrases en morceaux de CHUNK_BYTES octets au plus. @return string[] */
    public function chunks(string $text): array
    {
        $chunks = [];
        $current = '';
        foreach (TextTools::sentences($text) as $sentence) {
            // Une phrase plus longue que la limite est coupée par mots
            foreach ($this->splitLong($sentence) as $piece) {
                if ($current !== '' && strlen($current) + strlen($piece) > self::CHUNK_BYTES) {
                    $chunks[] = $current;
                    $current = '';
                }
                $current .= $piece;
            }
        }
        if (trim($current) !== '') {
            $chunks[] = $current;
        }
        return array_values(array_filter(array_map('trim', $chunks), static fn (string $c): bool => $c !== ''));
    }

    /** @return string[] */
    private function splitLong(string $sentence): array
    {
        if (strlen($sentence) <= self::CHUNK_BYTES) {
            return [$sentence];
        }
        $pieces = [];
        $buf = '';
        foreach (preg_split('/(?<=\s)/u', $sentence, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (strlen($buf) + strlen($word) > self::CHUNK_BYTES) {
                $pieces[] = $buf;
                $buf = '';
            }
            $buf .= $word;
        }
        if ($buf !== '') {
            $pieces[] = $buf;
        }
        return $pieces;
    }

    private function synthesize(string $text, string $lang): string
    {
        [$code, $json] = HttpClient::postJson(
            (string) $this->cfg['url'],
            [
                'input' => ['text' => $text],
                'voice' => ['languageCode' => self::VOICES[$lang], 'ssmlGender' => 'FEMALE'],
                'audioConfig' => ['audioEncoding' => 'MP3', 'speakingRate' => 0.95],
            ],
            ['X-goog-api-key: ' . $this->cfg['google_key']],
            (int) ($this->cfg['timeout'] ?? 30)
        );

        $audio = is_array($json) ? base64_decode((string) ($json['audioContent'] ?? ''), true) : false;
        if ($code !== 200 || $audio === false || $audio === '') {
            throw ApiException::unavailable('Google Text-to-Speech', 'HTTP ' . $code . ' ' . json_encode($json));
        }
        return $audio;
    }
}
