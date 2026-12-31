<?php
// Test autonome du score : php tests/PointScoreTest.php
require __DIR__ . '/../app/Core/PointScore.php';

use App\Core\PointScore;

$fail = 0;
function check(string $name, bool $cond): void
{
    global $fail;
    echo ($cond ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    $fail += $cond ? 0 : 1;
}
$p = fn($id, $prix, $stock, $km) => ['id_pv' => $id, 'prix' => $prix, 'stock' => $stock, 'distance_km' => $km];

check('aucun candidat -> liste vide', PointScore::rank([]) === []);
check('rupture exclue', PointScore::rank([$p(1, 10, 0, 1)]) === []);
check('distance inconnue exclue', PointScore::rank([['id_pv' => 1, 'prix' => 1, 'stock' => 5]]) === []);

$pts = [$p(1, 10, 10, 1), $p(2, 20, 10, 10), $p(3, 15, 2, 5)];
$r = PointScore::rank($pts);
check('le moins cher ET le plus proche gagne (score max 100 si stock >= 10)', $r[0]['id_pv'] === 1 && $r[0]['score'] === 100.0);
check('rang renseigné', $r[0]['rang'] === 1 && $r[2]['rang'] === 3);
check('scores dans [0,100]', min(array_column($r, 'score')) >= 0 && max(array_column($r, 'score')) <= 100);
check('trié par score décroissant', $r[0]['score'] >= $r[1]['score'] && $r[1]['score'] >= $r[2]['score']);

// profils : A = très bon marché mais loin, B = cher mais très proche
$ab = [$p('A', 5, 10, 20), $p('B', 25, 10, 1)];
check('profil prix -> A', PointScore::rank($ab, 'prix')[0]['id_pv'] === 'A');
check('profil proximité -> B', PointScore::rank($ab, 'proximite')[0]['id_pv'] === 'B');
check('profil inconnu = équilibré', PointScore::rank($ab, 'xyz') === PointScore::rank($ab, 'equilibre'));

check('stock plafonné à STOCK_CAP', PointScore::rank([$p(1, 5, 10, 1)])[0]['score'] === PointScore::rank([$p(1, 5, 500, 1)])[0]['score']);
check('valeurs identiques -> critère à 100 %', PointScore::rank([$p(1, 5, 10, 2), $p(2, 5, 10, 2)])[0]['detail']['prix'] === 100);
check('égalité parfaite : le plus proche d\'abord', PointScore::rank([$p(1, 5, 5, 3), $p(2, 5, 5, 3)])[0]['id_pv'] === 1);
check('poids = 100 % pour chaque profil', array_reduce(PointScore::PROFILES, fn($c, $w) => $c && abs($w['prix'] + $w['distance'] + $w['stock'] - 1) < 1e-9, true));

echo ($fail ? "\nECHECS: $fail" : "\nTOUT OK") . PHP_EOL;
exit($fail ? 1 : 0);
