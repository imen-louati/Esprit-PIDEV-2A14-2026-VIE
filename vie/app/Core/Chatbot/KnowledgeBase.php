<?php

namespace App\Core\Chatbot;

/**
 * RAG léger, 100 % PHP et sans coût : les documents Markdown de app/Knowledge/ sont découpés par titre (##),
 * puis classés par pertinence avec l'algorithme BM25 (normalisation des accents, arabe, français, anglais).
 * Les passages retenus sont injectés dans le prompt du modèle (« contexte »).
 */
final class KnowledgeBase
{
    private const STOP = [
        'le', 'la', 'les', 'un', 'une', 'des', 'du', 'de', 'et', 'ou', 'a', 'au', 'aux', 'en', 'dans', 'sur', 'pour', 'par', 'avec', 'sans',
        'est', 'sont', 'que', 'qui', 'quoi', 'quel', 'quelle', 'quels', 'ce', 'cet', 'cette', 'ces', 'mon', 'ma', 'mes', 'ton', 'ta', 'tes',
        'je', 'tu', 'il', 'elle', 'nous', 'vous', 'ils', 'elles', 'on', 'ne', 'pas', 'plus', 'se', 'si', 'y', 'ai', 'as', 'fait', 'faire',
        'tout', 'tous', 'toute', 'toutes', 'temps', 'envie', 'moi', 'lui', 'leur', 'ca', 'comment', 'puis', 'peut', 'peux', 'dois', 'doit', 'avoir', 'etre', 'cest', 'jai', 'quand', 'ou', 'donc', 'mais', 'tres',
        'the', 'a', 'an', 'and', 'or', 'of', 'to', 'in', 'on', 'for', 'with', 'is', 'are', 'what', 'how', 'can', 'do', 'does', 'my', 'i', 'it',
        'من', 'في', 'على', 'الى', 'عن', 'ما', 'هل', 'كيف', 'هو', 'هي', 'مع', 'او', 'ان', 'هذا', 'هذه',
    ];

    /** @var array<int,array{doc:string,title:string,text:string,tokens:array<string,int>,len:int}> */
    private array $chunks = [];
    /** @var array<string,int> */
    private array $df = [];
    private float $avgLen = 1.0;

    public function __construct(?string $dir = null)
    {
        $dir ??= __DIR__ . '/../../Knowledge';
        foreach (glob(rtrim($dir, '/') . '/*.md') ?: [] as $file) {
            $this->loadFile($file);
        }
        $total = 0;
        foreach ($this->chunks as $c) {
            $total += $c['len'];
            foreach (array_keys($c['tokens']) as $t) {
                $this->df[$t] = ($this->df[$t] ?? 0) + 1;
            }
        }
        $this->avgLen = $this->chunks === [] ? 1.0 : max(1.0, $total / count($this->chunks));
    }

    private function loadFile(string $file): void
    {
        $content = (string) file_get_contents($file);
        $doc = basename($file, '.md');
        $parts = preg_split('/^##\s+/m', $content) ?: [];
        array_shift($parts); // texte avant le premier titre ignoré
        foreach ($parts as $part) {
            $lines = explode("\n", trim($part), 2);
            $title = trim($lines[0]);
            $body = trim($lines[1] ?? '');
            if ($title === '' || $body === '') {
                continue;
            }
            // Le titre compte triple dans l'indexation ; la ligne « Mots-clés: » sert à la recherche multilingue.
            $tokens = self::tokenize($title . ' ' . $title . ' ' . $title . ' ' . $body);
            $this->chunks[] = [
                'doc' => $doc,
                'title' => $title,
                'text' => trim((string) preg_replace('/^Mots-clés:.*\R?/mu', '', $body)),
                'tokens' => array_count_values($tokens),
                'len' => count($tokens),
            ];
        }
    }

    /** Minuscules, sans accents, arabe normalisé. */
    public static function fold(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, [
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', "’" => "'", 'ñ' => 'n',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي', 'ـ' => '',
        ]);
        return (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s); // diacritiques arabes
    }

    /** @return string[] */
    public static function tokenize(string $text): array
    {
        $t = self::fold($text);
        preg_match_all('/[\p{L}\p{N}]+/u', $t, $m);
        $out = [];
        foreach ($m[0] as $w) {
            if (mb_strlen($w) < 2 || in_array($w, self::STOP, true)) {
                continue;
            }
            $out[] = self::stem($w);
        }
        return $out;
    }

    private static function stem(string $w): string
    {
        if (preg_match('/^\p{Arabic}+$/u', $w) === 1) {
            if (mb_strlen($w) > 4 && str_starts_with($w, 'ال')) {
                $w = mb_substr($w, 2);
            }
            return $w;
        }
        $n = strlen($w);
        if ($n > 4 && str_ends_with($w, 'aux')) {
            return substr($w, 0, -3) . 'al';
        }
        if ($n > 4 && (str_ends_with($w, 's') || str_ends_with($w, 'x'))) {
            return substr($w, 0, -1);
        }
        return $w;
    }

    /**
     * @return array<int,array{doc:string,title:string,text:string,score:float}>
     */
    public function search(string $query, int $limit = 3, float $minScore = 1.2): array
    {
        $q = array_unique(self::tokenize($query));
        if ($q === [] || $this->chunks === []) {
            return [];
        }
        $n = count($this->chunks);
        $k1 = 1.5;
        $b = 0.75;
        $scored = [];
        foreach ($this->chunks as $i => $c) {
            $score = 0.0;
            foreach ($q as $term) {
                $f = $c['tokens'][$term] ?? 0;
                if ($f === 0) {
                    continue;
                }
                $df = $this->df[$term] ?? 0;
                $idf = log(1 + ($n - $df + 0.5) / ($df + 0.5));
                $score += $idf * ($f * ($k1 + 1)) / ($f + $k1 * (1 - $b + $b * $c['len'] / $this->avgLen));
            }
            if ($score >= $minScore) {
                $scored[] = ['i' => $i, 'score' => $score];
            }
        }
        usort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);
        $out = [];
        foreach (array_slice($scored, 0, $limit) as $s) {
            $c = $this->chunks[$s['i']];
            $out[] = ['doc' => $c['doc'], 'title' => $c['title'], 'text' => $c['text'], 'score' => round($s['score'], 2)];
        }
        return $out;
    }

    public function count(): int
    {
        return count($this->chunks);
    }
}
