<?php

namespace App\Core;

/**
 * Outils de traitement du texte (français, anglais, arabe) partagés par les métiers IA :
 * normalisation, découpage en mots et en phrases, détection de la langue.
 */
final class TextTools
{
    private const STOP_FR = [
        'le','la','les','un','une','des','du','de','et','en','au','aux','ce','ces','cet','cette','je','tu','il','elle',
        'nous','vous','ils','elles','on','me','te','se','mon','ma','mes','ton','ta','tes','son','sa','ses','notre','nos',
        'votre','vos','leur','leurs','qui','que','quoi','dont','ou','mais','donc','or','ni','car','pour','par','sur','sous',
        'dans','avec','sans','chez','vers','entre','est','sont','etait','etre','ete','ai','as','a','avons','avez','ont',
        'avait','avoir','ne','pas','plus','tres','aussi','comme','si','y','ca','cela','ceci','fait','faire','tout','tous',
    ];
    private const STOP_EN = [
        'the','a','an','and','or','but','of','to','in','on','at','for','with','without','by','from','as','is','are','was',
        'were','be','been','being','have','has','had','do','does','did','i','you','he','she','it','we','they','me','him',
        'her','us','them','my','your','his','its','our','their','this','that','these','those','not','no','so','if','then',
        'than','very','also','just','about','into','over','after','before','what','which','who','whom','will','would','can',
    ];
    private const STOP_AR = [
        'في','من','على','الى','إلى','عن','مع','هذا','هذه','ذلك','تلك','التي','الذي','الذين','ان','أن','إن','كان','كانت',
        'هو','هي','هم','نحن','انا','أنا','انت','أنت','ما','لا','لم','لن','قد','كل','او','أو','ثم','حتى','بعد','قبل','كما',
    ];

    /** @var array<string,bool>|null */
    private static ?array $stopSet = null;

    /** Minuscules, sans accents ni diacritiques arabes, ponctuation remplacée par des espaces. */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        // Arabe : suppression des voyelles brèves (tashkeel) et du tatweel, unification des alef
        $text = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
        // Latin : retrait des accents (é -> e, ç -> c...)
        if (class_exists('\Transliterator')) {
            $tr = \Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC');
            if ($tr !== null) {
                $text = (string) $tr->transliterate($text);
            }
        }
        $text = str_replace(['œ', 'æ', '’'], ['oe', 'ae', "'"], $text);
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    /** Mots significatifs (stop-words retirés). @return string[] */
    public static function tokens(string $text): array
    {
        $stop = self::stopSet();
        $out = [];
        foreach (explode(' ', self::normalize($text)) as $word) {
            if ($word === '' || mb_strlen($word) < 2 || isset($stop[$word])) {
                continue;
            }
            $out[] = $word;
        }
        return $out;
    }

    /** Phrases d'origine (ponctuation conservée) pour la mise en évidence. @return string[] */
    public static function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?؟\n])/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return $parts === false ? [] : $parts;
    }

    /** Langue probable : 'ar', 'fr' ou 'en' (français par défaut si indécidable). */
    public static function detectLanguage(string $text): string
    {
        $letters = (int) preg_match_all('/\p{L}/u', $text);
        if ($letters === 0) {
            return 'fr';
        }
        $arabic = (int) preg_match_all('/\p{Arabic}/u', $text);
        if ($arabic / $letters > 0.3) {
            return 'ar';
        }

        $fr = array_flip(self::STOP_FR);
        $en = array_flip(self::STOP_EN);
        $scoreFr = 0;
        $scoreEn = 0;
        foreach (explode(' ', self::normalize($text)) as $word) {
            if (isset($fr[$word])) {
                $scoreFr++;
            }
            if (isset($en[$word])) {
                $scoreEn++;
            }
        }
        // Les accents propres au français pèsent dans la balance (« les » et « a » existent aussi en anglais)
        $scoreFr += (int) preg_match_all('/[éèêàùçôîâ]/u', mb_strtolower($text, 'UTF-8')) / 3;

        return $scoreEn > $scoreFr ? 'en' : 'fr';
    }

    /** @return array<string,bool> */
    private static function stopSet(): array
    {
        if (self::$stopSet === null) {
            self::$stopSet = [];
            foreach (array_merge(self::STOP_FR, self::STOP_EN, self::STOP_AR) as $word) {
                self::$stopSet[self::normalize($word)] = true;
            }
        }
        return self::$stopSet;
    }
}
