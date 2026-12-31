<?php
/**
 * Auto-test des métiers IA (sans base de données, sans clé d'API, sans réseau).
 * Lancer depuis la racine du projet :  php tests/ia_selftest.php
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap_cli.php';

use App\Core\BlogSummaryService;
use App\Core\DiscussionSummaryService;
use App\Core\DistressScorer;
use App\Core\EmotionApiService;
use App\Core\SimilarityService;
use App\Core\TextToSpeechService;
use App\Core\TextTools;
use App\Core\TranslationService;

$failures = 0;
function check(string $label, bool $ok): void
{
    global $failures;
    echo ($ok ? '  OK   ' : '  ECHEC ') . $label . "\n";
    if (!$ok) {
        $failures++;
    }
}

$a = "Ma chimiothérapie a commencé il y a trois mois. Les premiers jours ont été très difficiles à cause de la fatigue. Heureusement ma famille m'a beaucoup soutenue pendant le traitement.";
$b = "Ma chimiothérapie a commencé il y a trois mois. Les premiers jours étaient très durs à cause de la fatigue. Ma famille m'a énormément soutenue pendant tout le traitement.";
$c = "Je partage mes conseils pour une alimentation équilibrée pendant la radiothérapie : fruits, légumes et beaucoup d'eau chaque jour.";

echo "Métier 1 : publications similaires\n";
$sim = new SimilarityService();
$same = $sim->compare('Mon parcours', $a, 'Mon parcours', $a);
$close = $sim->compare('Mon parcours de chimiothérapie', $a, 'Mon parcours de chimio', $b);
$far = $sim->compare('Mon parcours de chimiothérapie', $a, 'Alimentation et radiothérapie', $c);
check('texte identique = 100 % de contenu', $same['contenu'] === 100);
check('reformulation proche entre 40 et 99 %', $close['global'] >= 40 && $close['global'] < 100);
check('sujets différents sous 30 %', $far['global'] < 30);
check('classement : identique > proche > différent', $same['global'] > $close['global'] && $close['global'] > $far['global']);
check('surlignage échappé contre le XSS', str_contains($sim->highlight('<script>alert(1)</script> Bonjour à tous mes amis.', ''), '&lt;script&gt;'));
check('phrase commune surlignée', str_contains($sim->highlight($a, $b), '<mark class="ia-match">'));

echo "Détection de la langue\n";
check('français', TextTools::detectLanguage($a) === 'fr');
check('anglais', TextTools::detectLanguage('The treatment started three months ago and I was very tired at the beginning.') === 'en');
check('arabe', TextTools::detectLanguage('بدأ العلاج الكيميائي قبل ثلاثة أشهر وكانت عائلتي معي') === 'ar');

echo "Métier 2 : traduction\n";
$noKey = new TranslationService(['provider' => 'auto', 'deepl_key' => '', 'google_key' => '']);
check('sans clé : service non configuré', !$noKey->isConfigured());
try {
    $noKey->translate(['Bonjour'], 'en');
    check('sans clé : exception', false);
} catch (\App\Core\ApiException $e) {
    check('sans clé : exception avec message lisible', str_contains($e->getMessage(), 'configurée'));
}

echo "Métier 3 : lecture vocale\n";
$tts = new TextToSpeechService(['google_key' => ''], sys_get_temp_dir());
check('sans clé : non configuré', !$tts->isConfigured());
$long = str_repeat('Une phrase assez longue pour remplir le morceau. ', 400);
$chunks = $tts->chunks($long);
check('texte long coupé en plusieurs morceaux', count($chunks) > 1);
check('chaque morceau < 5 000 octets (limite Google)', max(array_map('strlen', $chunks)) < 5000);
check('aucun texte perdu', strlen(implode(' ', $chunks)) >= strlen(trim($long)) - count($chunks));

echo "Métier 4 : résumé des discussions\n";
$mk = static fn (int $i, int $author, string $name, string $role, string $text): array => [
    'id_commentaire' => $i, 'id_auteur' => $author, 'first_name' => $name, 'last_name' => 'Test',
    'auteur_role' => $role, 'contenu' => $text, 'created_at' => '2026-12-0' . $i . ' 10:00:00',
];
$thread = [
    $mk(1, 2, 'Salma', 'patient', "Bon courage, je pense à toi. La fatigue après la chimiothérapie est normale."),
    $mk(2, 3, 'Karim', 'proche', "Moi aussi j'ai vécu la même chose. La chimiothérapie est difficile mais la famille aide beaucoup."),
    $mk(3, 4, 'Nadia', 'medecin', "Je vous conseille de bien vous hydrater et de consulter si la fatigue persiste pendant la chimiothérapie."),
    $mk(4, 2, 'Salma', 'patient', "Merci pour vos conseils, la famille et le repos m'aident pendant le traitement."),
];
$ds = new DiscussionSummaryService();
$labels = ['like' => "J'aime", 'courage' => 'Courage'];
check('moins de 3 commentaires : pas de résumé', $ds->summarize(array_slice($thread, 0, 2), [], []) === null);
$sum = $ds->summarize($thread, ['like' => 1, 'courage' => 3], $labels);
check('4 commentaires, 3 participants', $sum !== null && $sum['nb_commentaires'] === 4 && $sum['nb_participants'] === 3);
check('thème principal : chimiothérapie', $sum !== null && $sum['themes'][0]['mot'] === 'chimiothérapie');
check('personne la plus active : Salma', $sum !== null && str_starts_with((string) $sum['plus_actif']['nom'], 'Salma'));
check('réaction dominante : Courage', $sum !== null && $sum['reaction_dominante']['libelle'] === 'Courage');
check('1 à 3 points clés sans doublon', $sum !== null && count($sum['points_cles']) >= 1 && count($sum['points_cles']) <= 3);
check('ton détecté (au moins un marqueur)', $sum !== null && $sum['ton_dominant'] !== null);

echo "Métier 5 : résumé IA d'un blog long\n";
$bs = new BlogSummaryService(['provider' => 'auto', 'gemini_key' => '', 'anthropic_key' => '', 'min_chars' => 300, 'points' => 3]);
check('sans clé : pas d\'IA', !$bs->hasAi());
$parsed = BlogSummaryService::parse("Résumé : Une patiente raconte son parcours.\n- Fatigue au début\n- Famille présente\n* Espoir");
check('analyse de la réponse : résumé', $parsed['resume'] === 'Une patiente raconte son parcours.');
check('analyse de la réponse : 3 points clés', $parsed['points'] === ['Fatigue au début', 'Famille présente', 'Espoir']);
$longText = "La chimiothérapie est très éprouvante. La fatigue est présente chaque jour. Ma famille est à mes côtés. Je garde espoir malgré tout. Le médecin est rassurant. Les séances durent plusieurs heures.";
$fallback = $bs->summarize('Mon parcours', $longText, 'fr');
check('secours sans IA : résumé non vide, plus court que le texte', $fallback['fournisseur'] === 'local' && $fallback['resume'] !== '' && strlen($fallback['resume']) < strlen($longText));

echo "Métier 6 : détection des commentaires nécessitant un soutien\n";
$masked = EmotionApiService::mask('Écrivez-moi : a.b@mail.tn ou +216 22 333 444, https://exemple.tn/x');
check('coordonnées masquées avant l\'envoi à l\'API', !preg_match('/mail\.tn|333|exemple/', $masked));
$api = EmotionApiService::parse("```json\n{\"emotions\":{\"peur\":7,\"inconnue\":1},\"expressions\":[{\"categorie\":\"solitude\",\"texte\":\"seule\"},{\"categorie\":\"x\",\"texte\":\"y\"}]}\n```");
check('réponse de l\'API : valeurs bornées, champs inconnus ignorés', $api['emotions']['peur'] === 1.0 && !isset($api['emotions']['inconnue']) && count($api['expressions']) === 1);
check('API désactivée : aucun envoi', !(new EmotionApiService(['api_enabled' => false, 'gemini_key' => 'x']))->isConfigured());
try {
    $r = (new DistressScorer((string) (getenv('PYTHON_BIN') ?: '')))->score("Je suis fatigué de tous ces traitements, j'ai l'impression de ne plus avoir la force de continuer.", null, 0);
    check('Python trouvé, exemple classé « eleve » (score ' . $r['score'] . ')', $r['niveau'] === 'eleve');
} catch (\RuntimeException $e) {
    check('Python trouvé (' . $e->getMessage() . ')', false);
}

echo $failures === 0 ? "\nTout est OK.\n" : "\n$failures échec(s).\n";
exit($failures === 0 ? 0 : 1);
