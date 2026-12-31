<?php

namespace App\Core;

/**
 * Métier « Résumé intelligent des discussions ».
 *
 * Résume les commentaires d'un blog sans API externe (calcul local, rien ne quitte le serveur) :
 *  - Chiffres      : commentaires, participants, période, personne la plus active, répartition par rôle ;
 *  - Thèmes        : mots présents dans le plus de commentaires (fréquence documentaire), écrits comme dans le texte ;
 *  - Ton           : % de commentaires contenant des marqueurs de soutien, d'inquiétude, de conseil ou de partage
 *                    d'expérience (lexiques français, anglais et arabe) ; le plus fréquent donne le « ton dominant » ;
 *  - Points clés   : résumé par extraction. Chaque phrase reçoit un score (somme de la fréquence documentaire de ses
 *                    mots, divisée par la racine de sa longueur) ; on garde les meilleures, sans redondance (Jaccard < 0,5) ;
 *  - Réaction      : la réaction la plus donnée au blog.
 */
final class DiscussionSummaryService
{
    public const MIN_COMMENTS = 3;
    private const MAX_POINTS = 3;
    private const MAX_SENTENCE_CHARS = 240;

    /** Mots trop courants dans une discussion pour être des « thèmes ». */
    private const GENERIC = [
        'merci', 'beaucoup', 'vraiment', 'toujours', 'jamais', 'encore', 'bonjour', 'bonsoir', 'bravo', 'tout', 'tous',
        'toute', 'toutes', 'cette', 'comme', 'moi', 'toi', 'elle', 'avoir', 'etre', 'faire', 'peut', 'peux', 'bien',
        'pendant', 'apres', 'avant', 'depuis', 'alors', 'ainsi', 'parce', 'entre', 'dans', 'pour', 'chez', 'aussi', 'plus', 'tres',
        'thanks', 'thank', 'really', 'very', 'much', 'with', 'that', 'this', 'have',
    ];

    /** Marqueurs par ton. Sans espace : début de mot (« encourag » couvre encourager, encouragement...). Avec espace : expression. */
    private const TONES = [
        'soutien' => [
            'label' => 'encourageant et solidaire',
            'markers' => ['courage', 'bravo', 'soutien', 'soutenir', 'encourag', 'priere', 'prie pour', 'je prie', 'pensee', 'je pense a',
                'avec toi', 'avec vous', 'je suis la', 'ensemble', 'espoir', 'bonne continuation', 'bisou', 'guerir', 'gueri', 'fier',
                'fiere', 'admire', 'inspir', 'dieu', 'inchallah', 'strength', 'stay strong', 'proud', 'hope', 'prayers', 'sending love',
                'god bless', 'شفاء', 'الله يشفيك', 'صبر', 'دعاء', 'ربي'],
        ],
        'inquietude' => [
            'label' => 'inquiet et éprouvé',
            'markers' => ['peur', 'douleur', 'difficile', 'fatigu', 'angoiss', 'triste', 'inquiet', 'souffr', 'pleur', 'solitude', 'isole', 'epuis',
                'stress', 'anxi', 'deprim', 'cauchemar', 'effray', 'insupportable', 'afraid', 'in pain', 'painful', 'scared', 'tired', 'anxious',
                'lonely', 'struggl', 'خوف', 'الم', 'تعب', 'وحيد'],
        ],
        'conseil' => [
            'label' => 'orienté conseils',
            'markers' => ['conseil', 'essay', 'essai', 'recommand', 'suggere', 'il faut', 'medecin', 'docteur', 'consult', 'alimentation', 'hydrat',
                'repos', 'sport', 'astuce', 'vous devriez', 'tu devrais', 'n hesite', 'advice', 'recommend', 'should', 'نصيحه', 'انصح', 'طبيب'],
        ],
        'experience' => [
            'label' => 'basé sur le partage d\'expériences',
            'markers' => ['moi aussi', 'pareil', 'meme chose', 'meme situation', 'j ai vecu', 'j ai connu', 'mon experience', 'je comprends',
                'je comprend', 'je connais', 'traverse', 'me too', 'same here', 'i went through', 'i understand', 'been there', 'انا ايضا', 'مررت'],
        ],
    ];

    /** @var array<string,array<string,string[]>>|null marqueurs normalisés, calculés une seule fois */
    private static ?array $normTones = null;

    /**
     * @param array<int,array<string,mixed>> $comments lignes de CommentModel::findByBlog() (contenu, created_at, id_auteur, first_name, last_name, auteur_role)
     * @param array<string,int> $reactionCounts type => nombre (ReactionModel::countsByType)
     * @param array<string,string> $reactionLabels type => libellé (ReactionModel::TYPES)
     * @return array<string,mixed>|null null s'il y a moins de $min commentaires
     */
    public function summarize(array $comments, array $reactionCounts, array $reactionLabels, int $min = self::MIN_COMMENTS, int $maxPoints = self::MAX_POINTS): ?array
    {
        $n = count($comments);
        if ($n < max(1, $min)) {
            return null;
        }

        // ---------- Participants ----------
        $perAuthor = [];
        $roles = [];
        foreach ($comments as $c) {
            $aid = (int) $c['id_auteur'];
            $perAuthor[$aid]['n'] = ($perAuthor[$aid]['n'] ?? 0) + 1;
            $perAuthor[$aid]['nom'] = trim($c['first_name'] . ' ' . $c['last_name']);
            $roles[(string) $c['auteur_role']][$aid] = true;
        }
        $mostActive = null;
        foreach ($perAuthor as $info) {
            if ($info['n'] >= 2 && ($mostActive === null || $info['n'] > $mostActive['n'])) {
                $mostActive = ['nom' => $info['nom'], 'n' => $info['n']];
            }
        }
        $byRole = [];
        foreach ($roles as $role => $authors) {
            $byRole[$role] = count($authors);
        }
        arsort($byRole);

        // ---------- Fréquences des mots ----------
        $df = [];        // mot normalisé => nombre de commentaires qui le contiennent
        $surface = [];   // mot normalisé => [forme écrite => occurrences]
        $generic = array_flip(array_map([TextTools::class, 'normalize'], self::GENERIC));
        foreach ($comments as $c) {
            $seen = [];
            preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower((string) $c['contenu'], 'UTF-8'), $m);
            foreach ($m[0] as $raw) {
                $norm = TextTools::normalize($raw);
                if (mb_strlen($norm) < 4 || isset($generic[$norm]) || TextTools::tokens($norm) === []) {
                    continue;
                }
                $seen[$norm] = true;
                $surface[$norm][$raw] = ($surface[$norm][$raw] ?? 0) + 1;
            }
            foreach (array_keys($seen) as $norm) {
                $df[$norm] = ($df[$norm] ?? 0) + 1;
            }
        }

        // ---------- Thèmes ----------
        $minDf = $n >= 4 ? 2 : 1;
        $candidates = array_filter($df, static fn (int $d): bool => $d >= $minDf);
        uksort($candidates, static function (string $a, string $b) use ($candidates, $surface): int {
            return [$candidates[$b], array_sum($surface[$b]), $a] <=> [$candidates[$a], array_sum($surface[$a]), $b];
        });
        $themes = [];
        foreach (array_slice(array_keys($candidates), 0, 5) as $norm) {
            arsort($surface[$norm]);
            $themes[] = ['mot' => (string) array_key_first($surface[$norm]), 'commentaires' => $df[$norm]];
        }

        // ---------- Ton ----------
        $tones = $this->tones($comments);
        $dominant = null;
        foreach ($tones as $key => $t) {
            if ($t['pourcentage'] > 0 && ($dominant === null || $t['pourcentage'] > $tones[$dominant]['pourcentage'])) {
                $dominant = $key;
            }
        }

        // Un second ton est signalé s'il concerne au moins 30 % des commentaires (un fil de soutien parle aussi de fatigue ou de peur)
        $secondary = null;
        foreach ($tones as $key => $t) {
            if ($key !== $dominant && $t['pourcentage'] >= 30 && ($secondary === null || $t['pourcentage'] > $tones[$secondary]['pourcentage'])) {
                $secondary = $key;
            }
        }

        // ---------- Points clés (extraction) ----------
        $points = $this->keyPoints($comments, $df, $maxPoints);

        // ---------- Réaction dominante ----------
        $topReaction = null;
        $totalReactions = array_sum($reactionCounts);
        if ($totalReactions > 0) {
            arsort($reactionCounts);
            $type = (string) array_key_first($reactionCounts);
            $topReaction = ['libelle' => $reactionLabels[$type] ?? $type, 'nombre' => (int) $reactionCounts[$type]];
        }

        $first = (string) $comments[0]['created_at'];
        $last = (string) $comments[$n - 1]['created_at'];
        $summary = [
            'nb_commentaires' => $n,
            'nb_participants' => count($perAuthor),
            'premier' => $first,
            'dernier' => $last,
            'plus_actif' => $mostActive,
            'roles' => $byRole,
            'themes' => $themes,
            'tons' => $tones,
            'ton_dominant' => $dominant,
            'ton_dominant_label' => $dominant !== null ? self::TONES[$dominant]['label'] : 'neutre',
            'ton_secondaire' => $secondary,
            'points_cles' => $points,
            'reaction_dominante' => $topReaction,
            'nb_reactions' => $totalReactions,
        ];
        $summary['texte'] = $this->text($summary);
        return $summary;
    }

    /** Phrase de synthèse (utilisable telle quelle, par exemple pour la lecture vocale). */
    private function text(array $s): string
    {
        $parts = [];
        $parts[] = sprintf(
            '%d commentaire%s de %d participant%s.',
            $s['nb_commentaires'],
            $s['nb_commentaires'] > 1 ? 's' : '',
            $s['nb_participants'],
            $s['nb_participants'] > 1 ? 's' : ''
        );
        if ($s['ton_dominant'] !== null) {
            $line = sprintf('Le ton est %s (%d %% des commentaires)', $s['ton_dominant_label'], $s['tons'][$s['ton_dominant']]['pourcentage']);
            if ($s['ton_secondaire'] !== null) {
                $line .= sprintf(', avec aussi un ton %s (%d %%)', $s['tons'][$s['ton_secondaire']]['label'], $s['tons'][$s['ton_secondaire']]['pourcentage']);
            }
            $parts[] = $line . '.';
        }
        if ($s['themes'] !== []) {
            $parts[] = 'Thèmes : ' . implode(', ', array_column($s['themes'], 'mot')) . '.';
        }
        if ($s['reaction_dominante'] !== null) {
            $parts[] = sprintf('Réaction la plus fréquente : %s (%d).', $s['reaction_dominante']['libelle'], $s['reaction_dominante']['nombre']);
        }
        return implode(' ', $parts);
    }

    /** @return array<string,array{label:string,commentaires:int,pourcentage:int}> */
    private function tones(array $comments): array
    {
        $norm = self::normalizedTones();
        $count = array_fill_keys(array_keys(self::TONES), 0);

        foreach ($comments as $c) {
            $text = ' ' . TextTools::normalize((string) $c['contenu']) . ' ';
            foreach ($norm as $key => $markers) {
                foreach ($markers as $marker) {
                    // Les marqueurs commencent un mot : on cherche « espace + marqueur »
                    if (str_contains($text, ' ' . $marker)) {
                        $count[$key]++;
                        break;
                    }
                }
            }
        }

        $total = count($comments);
        $out = [];
        foreach (self::TONES as $key => $def) {
            $out[$key] = [
                'label' => $def['label'],
                'commentaires' => $count[$key],
                'pourcentage' => (int) round($count[$key] / $total * 100),
            ];
        }
        return $out;
    }

    /** @return array<string,string[]> */
    private static function normalizedTones(): array
    {
        if (self::$normTones === null) {
            self::$normTones = [];
            foreach (self::TONES as $key => $def) {
                self::$normTones[$key] = array_values(array_unique(array_filter(
                    array_map([TextTools::class, 'normalize'], $def['markers']),
                    static fn (string $m): bool => $m !== ''
                )));
            }
        }
        return self::$normTones;
    }

    /**
     * Meilleures phrases de la discussion, sans doublons d'idée.
     * @param array<string,int> $df
     * @return array<int,array{texte:string,auteur:string,role:string,id_commentaire:int,score:float}>
     */
    private function keyPoints(array $comments, array $df, int $max): array
    {
        $scored = [];
        foreach ($comments as $c) {
            foreach (TextTools::sentences((string) $c['contenu']) as $sentence) {
                $text = trim($sentence);
                $tokens = TextTools::tokens($text);
                if (count($tokens) < 4 || mb_strlen($text) > self::MAX_SENTENCE_CHARS) {
                    continue;
                }
                $sum = 0;
                foreach (array_unique($tokens) as $t) {
                    $sum += $df[$t] ?? 0;
                }
                if ($sum === 0) {
                    continue;
                }
                $scored[] = [
                    'texte' => $text,
                    'auteur' => trim($c['first_name'] . ' ' . $c['last_name']),
                    'role' => (string) $c['auteur_role'],
                    'id_commentaire' => (int) $c['id_commentaire'],
                    'score' => round($sum / sqrt(count($tokens)), 2),
                    'set' => array_flip(array_unique($tokens)),
                ];
            }
        }
        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $picked = [];
        foreach ($scored as $cand) {
            foreach ($picked as $p) {
                $inter = count(array_intersect_key($cand['set'], $p['set']));
                $union = count($cand['set']) + count($p['set']) - $inter;
                if ($union > 0 && $inter / $union >= 0.5) {
                    continue 2;
                }
            }
            $picked[] = $cand;
            if (count($picked) >= $max) {
                break;
            }
        }

        return array_map(static function (array $p): array {
            unset($p['set']);
            return $p;
        }, $picked);
    }
}
