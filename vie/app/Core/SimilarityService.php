<?php

namespace App\Core;

/**
 * Métier « Détection des publications similaires ».
 *
 * Calcul local (aucune API, aucune donnée ne quitte le serveur) en traitement automatique du langage :
 *  - Contenu   : 60 % cosinus des fréquences de mots (TF) + 40 % Jaccard des « shingles » de 3 mots
 *                (le cosinus repère les textes qui parlent de la même chose, les shingles repèrent le copier-coller) ;
 *  - Titre     : moyenne du Jaccard des mots et de la ressemblance des caractères (similar_text) ;
 *  - Mots-clés : Jaccard des 10 mots les plus fréquents de chaque texte ;
 *  - Global    : 60 % contenu + 20 % titre + 20 % mots-clés.
 * Tous les pourcentages sont des entiers de 0 à 100.
 */
final class SimilarityService
{
    private const SHINGLE = 3;
    private const KEYWORDS = 10;

    /**
     * @return array{contenu:int,titre:int,mots_cles:int,global:int}
     */
    public function compare(string $titleA, string $textA, string $titleB, string $textB): array
    {
        $tokA = TextTools::tokens($textA);
        $tokB = TextTools::tokens($textB);

        $contenu = $this->contentScore($tokA, $tokB);
        $titre = $this->titleScore($titleA, $titleB);
        $motsCles = $this->jaccard($this->keywords($tokA), $this->keywords($tokB));
        $global = 0.6 * $contenu + 0.2 * $titre + 0.2 * $motsCles;

        return [
            'contenu' => self::pct($contenu),
            'titre' => self::pct($titre),
            'mots_cles' => self::pct($motsCles),
            'global' => self::pct($global),
        ];
    }

    /**
     * Classe les blogs candidats du plus au moins proche de la référence.
     *
     * @param array{titre:string,contenu:string} $reference
     * @param array<int,array<string,mixed>> $candidates lignes avec id_blog, titre, contenu (+ auteur)
     * @return array<int,array<string,mixed>> candidats enrichis de 'score' (tableau de compare()) et 'niveau'
     */
    public function findSimilar(array $reference, array $candidates, int $minPercent, int $limit = 5): array
    {
        $refTok = TextTools::tokens($reference['contenu']);
        $refKeywords = $this->keywords($refTok);
        $results = [];

        foreach ($candidates as $row) {
            $tok = TextTools::tokens((string) $row['contenu']);
            $contenu = $this->contentScore($refTok, $tok);
            $titre = $this->titleScore($reference['titre'], (string) $row['titre']);
            $motsCles = $this->jaccard($refKeywords, $this->keywords($tok));
            $global = self::pct(0.6 * $contenu + 0.2 * $titre + 0.2 * $motsCles);

            if ($global < $minPercent) {
                continue;
            }
            $row['score'] = [
                'contenu' => self::pct($contenu),
                'titre' => self::pct($titre),
                'mots_cles' => self::pct($motsCles),
                'global' => $global,
            ];
            $results[] = $row;
        }

        usort($results, static fn (array $a, array $b): int => $b['score']['global'] <=> $a['score']['global']);
        return array_slice($results, 0, $limit);
    }

    /** Libellé et classe CSS selon le pourcentage global et les seuils de config.php. */
    public static function level(int $percent, array $ia): array
    {
        if ($percent >= (int) ($ia['similarity_duplicate'] ?? 85)) {
            return ['Doublon probable', 'danger'];
        }
        if ($percent >= (int) ($ia['similarity_close'] ?? 60)) {
            return ['Très proche', 'warn'];
        }
        return ['Sujet voisin', 'info'];
    }

    /**
     * Texte échappé (HTML sûr) où les phrases présentes aussi dans l'autre texte sont entourées de <mark>.
     * Une phrase est « commune » si elle compte au moins 3 mots et ressemble à 80 % ou plus à une phrase de l'autre texte.
     */
    public function highlight(string $text, string $other): string
    {
        $otherSets = [];
        foreach (TextTools::sentences($other) as $sentence) {
            $words = array_unique(TextTools::tokens($sentence));
            if (count($words) >= 3) {
                $otherSets[] = array_flip($words);
            }
        }

        $html = '';
        foreach (TextTools::sentences($text) as $sentence) {
            $safe = htmlspecialchars($sentence, ENT_QUOTES, 'UTF-8');
            $words = array_unique(TextTools::tokens($sentence));
            $common = false;
            if (count($words) >= 3) {
                foreach ($otherSets as $set) {
                    $inter = count(array_intersect_key($set, array_flip($words)));
                    $union = count($set) + count($words) - $inter;
                    if ($union > 0 && $inter / $union >= 0.8) {
                        $common = true;
                        break;
                    }
                }
            }
            $html .= $common ? '<mark class="ia-match">' . $safe . '</mark>' : $safe;
        }
        return $html;
    }

    // ---------- Calculs ----------

    /** @param string[] $a @param string[] $b */
    private function contentScore(array $a, array $b): float
    {
        if ($a === [] || $b === []) {
            return 0.0;
        }
        $cosine = $this->cosine(array_count_values($a), array_count_values($b));
        $shA = $this->shingles($a);
        $shB = $this->shingles($b);
        if ($shA === [] || $shB === []) {
            return $cosine;
        }
        return 0.6 * $cosine + 0.4 * $this->jaccard($shA, $shB);
    }

    private function titleScore(string $a, string $b): float
    {
        $na = TextTools::normalize($a);
        $nb = TextTools::normalize($b);
        if ($na === '' || $nb === '') {
            return 0.0;
        }
        $jaccard = $this->jaccard(array_unique(TextTools::tokens($a)), array_unique(TextTools::tokens($b)));
        similar_text($na, $nb, $percent);
        return 0.5 * $jaccard + 0.5 * ($percent / 100);
    }

    /** @param array<string,int> $a @param array<string,int> $b */
    private function cosine(array $a, array $b): float
    {
        $dot = 0.0;
        foreach ($a as $word => $count) {
            if (isset($b[$word])) {
                $dot += $count * $b[$word];
            }
        }
        $normA = sqrt(array_sum(array_map(static fn (int $c): int => $c * $c, $a)));
        $normB = sqrt(array_sum(array_map(static fn (int $c): int => $c * $c, $b)));
        return ($normA > 0 && $normB > 0) ? $dot / ($normA * $normB) : 0.0;
    }

    /** @param array<int|string,string> $a @param array<int|string,string> $b */
    private function jaccard(array $a, array $b): float
    {
        $setA = array_flip(array_values($a));
        $setB = array_flip(array_values($b));
        if ($setA === [] && $setB === []) {
            return 0.0;
        }
        $inter = count(array_intersect_key($setA, $setB));
        $union = count($setA) + count($setB) - $inter;
        return $union > 0 ? $inter / $union : 0.0;
    }

    /** @param string[] $tokens @return string[] */
    private function shingles(array $tokens): array
    {
        $out = [];
        $n = count($tokens) - self::SHINGLE + 1;
        for ($i = 0; $i < $n; $i++) {
            $out[] = implode(' ', array_slice($tokens, $i, self::SHINGLE));
        }
        return array_values(array_unique($out));
    }

    /** Les mots (4 lettres ou plus) les plus fréquents. @param string[] $tokens @return string[] */
    private function keywords(array $tokens): array
    {
        $counts = array_count_values(array_filter($tokens, static fn (string $w): bool => mb_strlen($w) >= 4));
        arsort($counts);
        return array_slice(array_keys($counts), 0, self::KEYWORDS);
    }

    private static function pct(float $ratio): int
    {
        return (int) round(max(0.0, min(1.0, $ratio)) * 100);
    }
}
