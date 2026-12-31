<?php

namespace App\Core;

/**
 * Métier avancé : classement des points de vente pour un produit.
 *
 * Score /100 = somme pondérée de trois critères, chacun ramené entre 0 et 1 :
 *  - prix      : 1 pour le moins cher parmi les candidats, 0 pour le plus cher
 *  - distance  : 1 pour le plus proche, 0 pour le plus éloigné
 *  - stock     : min(stock, STOCK_CAP) / STOCK_CAP (au-delà de STOCK_CAP unités, le stock rassure autant)
 * Prix et distance sont relatifs aux candidats : le score compare les options entre elles.
 * Si tous les candidats ont la même valeur sur un critère, ce critère vaut 1 pour tous.
 * Seuls les points de vente en stock et avec une distance connue sont candidats.
 */
final class PointScore
{
    public const STOCK_CAP = 10;

    public const PROFILES = [
        'equilibre' => ['label' => 'Équilibré', 'prix' => 0.40, 'distance' => 0.40, 'stock' => 0.20],
        'prix' => ['label' => 'Moins cher', 'prix' => 0.60, 'distance' => 0.25, 'stock' => 0.15],
        'proximite' => ['label' => 'Plus proche', 'prix' => 0.20, 'distance' => 0.65, 'stock' => 0.15],
    ];

    /**
     * @param array  $points  lignes de ShopModel::chercherPoints() avec id_alim > 0 et position (prix, stock, distance_km)
     * @param string $profile clé de self::PROFILES
     * @return array candidats triés du meilleur au moins bon, enrichis de rang, score et detail (en %)
     */
    public static function rank(array $points, string $profile = 'equilibre'): array
    {
        $w = self::PROFILES[$profile] ?? self::PROFILES['equilibre'];

        $candidates = array_values(array_filter($points, static function (array $p): bool {
            return isset($p['prix'], $p['stock'], $p['distance_km']) && (int) $p['stock'] > 0;
        }));
        if ($candidates === []) {
            return [];
        }

        $prix = array_map(static fn($p) => (float) $p['prix'], $candidates);
        $dist = array_map(static fn($p) => (float) $p['distance_km'], $candidates);
        $minP = min($prix);
        $maxP = max($prix);
        $minD = min($dist);
        $maxD = max($dist);

        foreach ($candidates as $i => $p) {
            $detail = [
                'prix' => $maxP > $minP ? ($maxP - $prix[$i]) / ($maxP - $minP) : 1.0,
                'distance' => $maxD > $minD ? ($maxD - $dist[$i]) / ($maxD - $minD) : 1.0,
                'stock' => min((int) $p['stock'], self::STOCK_CAP) / self::STOCK_CAP,
            ];
            $score = $w['prix'] * $detail['prix'] + $w['distance'] * $detail['distance'] + $w['stock'] * $detail['stock'];

            $candidates[$i]['score'] = round($score * 100, 1);
            $candidates[$i]['detail'] = array_map(static fn($v) => (int) round($v * 100), $detail);
        }

        // à score égal : le plus proche, puis le moins cher
        usort($candidates, static function (array $a, array $b): int {
            return [$b['score'], (float) $a['distance_km'], (float) $a['prix']]
                <=> [$a['score'], (float) $b['distance_km'], (float) $b['prix']];
        });
        foreach ($candidates as $i => $p) {
            $candidates[$i]['rang'] = $i + 1;
        }

        return $candidates;
    }
}
