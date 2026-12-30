<?php

namespace App\Models;

use PDO;

/**
 * Métier avancé : analyse des dons (dons confirmés uniquement).
 * KPI, séries mensuelles + moyenne mobile + prévision (régression linéaire),
 * progression des objectifs par événement, segmentation des donateurs,
 * détection de dons atypiques (z-score) et recommandations automatiques.
 */
final class DonationAnalytics
{
    private const TIERS = [
        ['key' => 'small', 'label' => 'Petits dons (< 50 TND)', 'max' => 50.0],
        ['key' => 'medium', 'label' => 'Dons moyens (50 à 199 TND)', 'max' => 200.0],
        ['key' => 'large', 'label' => 'Grands dons (≥ 200 TND)', 'max' => INF],
    ];

    public static function build(PDO $db, int $months = 12, int $eventId = 0): array
    {
        $months = in_array($months, [3, 6, 12, 24], true) ? $months : 12;
        $since = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));

        $where = "d.status = 'confirmed' AND COALESCE(d.confirmed_at, d.created_at) >= :since";
        $params = ['since' => $since . ' 00:00:00'];
        if ($eventId > 0) {
            $where .= ' AND d.evenement_id = :event';
            $params['event'] = $eventId;
        }

        $stmt = $db->prepare(
            "SELECT d.id, d.montant, COALESCE(d.confirmed_at, d.created_at) AS dt, d.donateur_id, d.sponsor_id, d.evenement_id,
                    COALESCE(s.nom, NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))), ''), 'Anonyme') AS donor_name,
                    (SELECT p.provider FROM paiements p WHERE p.don_id = d.id AND p.status = 'completed' ORDER BY p.id DESC LIMIT 1) AS provider
             FROM dons d
             LEFT JOIN users u ON u.id = d.donateur_id
             LEFT JOIN sponsors s ON s.id = d.sponsor_id
             WHERE " . $where . ' ORDER BY dt ASC LIMIT 50000'
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $amounts = array_map(static fn($r) => (float) $r['montant'], $rows);
        $total = array_sum($amounts);
        $count = count($rows);

        $data = [
            'months' => $months,
            'eventId' => $eventId,
            'since' => $since,
            'kpi' => self::kpis($db, $rows, $amounts, $total, $count, $params, $where),
            'monthly' => self::monthly($rows, $months),
            'events' => self::eventsProgress($db),
            'sources' => self::sources($rows),
            'tiers' => self::tiers($amounts),
            'topDonors' => self::topDonors($rows, $total),
            'anomalies' => self::anomalies($rows, $amounts),
            'weekdays' => self::weekdays($rows),
        ];
        $data['insights'] = self::insights($data, $total, $count);

        return $data;
    }

    private static function kpis(PDO $db, array $rows, array $amounts, float $total, int $count, array $params, string $where): array
    {
        sort($amounts);
        $median = 0.0;
        if ($count > 0) {
            $mid = intdiv($count, 2);
            $median = $count % 2 === 1 ? $amounts[$mid] : ($amounts[$mid - 1] + $amounts[$mid]) / 2;
        }

        $donors = [];
        foreach ($rows as $r) {
            $donors[self::donorKey($r)] = ($donors[self::donorKey($r)] ?? 0) + 1;
        }
        $repeat = count(array_filter($donors, static fn($n) => $n >= 2));

        $status = ['pending' => 0, 'rejected' => 0, 'pendingAmount' => 0.0];
        foreach ($db->query("SELECT status, COUNT(*) c, COALESCE(SUM(montant),0) t FROM dons GROUP BY status")->fetchAll() as $s) {
            if ($s['status'] === 'pending') {
                $status['pending'] = (int) $s['c'];
                $status['pendingAmount'] = (float) $s['t'];
            } elseif ($s['status'] === 'rejected') {
                $status['rejected'] = (int) $s['c'];
            }
        }
        $allConfirmed = (int) $db->query("SELECT COUNT(*) FROM dons WHERE status = 'confirmed'")->fetchColumn();
        $decided = $allConfirmed + $status['rejected'] + $status['pending'];

        return [
            'total' => $total,
            'count' => $count,
            'average' => $count > 0 ? $total / $count : 0.0,
            'median' => $median,
            'max' => $count > 0 ? max($amounts) : 0.0,
            'donors' => count($donors),
            'repeatDonors' => $repeat,
            'retention' => count($donors) > 0 ? round($repeat / count($donors) * 100) : 0,
            'pending' => $status['pending'],
            'pendingAmount' => $status['pendingAmount'],
            'rejected' => $status['rejected'],
            'confirmRate' => $decided > 0 ? round($allConfirmed / $decided * 100) : 0,
        ];
    }

    private static function donorKey(array $r): string
    {
        if ($r['sponsor_id'] !== null) {
            return 's' . $r['sponsor_id'];
        }
        if ($r['donateur_id'] !== null) {
            return 'u' . $r['donateur_id'];
        }
        return 'a' . $r['id'];
    }

    /** Série mensuelle complète (mois sans don = 0), moyenne mobile 3 mois et prévision. */
    private static function monthly(array $rows, int $months): array
    {
        $labels = [];
        $sum = [];
        $cnt = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = strtotime('first day of -' . $i . ' months');
            $key = date('Y-m', $ts);
            $labels[$key] = self::monthLabel($ts);
            $sum[$key] = 0.0;
            $cnt[$key] = 0;
        }
        foreach ($rows as $r) {
            $key = substr((string) $r['dt'], 0, 7);
            if (isset($sum[$key])) {
                $sum[$key] += (float) $r['montant'];
                $cnt[$key]++;
            }
        }

        $keys = array_keys($labels);
        $values = array_values($sum);
        $n = count($values);
        $currentKey = date('Y-m');

        // Mois complets = tous sauf le mois en cours.
        $completeIdx = [];
        foreach ($keys as $i => $k) {
            if ($k !== $currentKey) {
                $completeIdx[] = $i;
            }
        }

        $ma = [];
        foreach ($values as $i => $v) {
            if ($i < 2 || $keys[$i] === $currentKey) {
                $ma[] = null;
                continue;
            }
            $ma[] = round(($values[$i] + $values[$i - 1] + $values[$i - 2]) / 3, 2);
        }

        // Régression linéaire (moindres carrés) sur les mois complets.
        $forecast = ['slope' => 0.0, 'intercept' => 0.0, 'current' => null, 'next' => null, 'reliable' => false, 'r2' => 0.0];
        $m = count($completeIdx);
        if ($m >= 3) {
            $sx = $sy = $sxy = $sxx = 0.0;
            foreach ($completeIdx as $x) {
                $y = $values[$x];
                $sx += $x;
                $sy += $y;
                $sxy += $x * $y;
                $sxx += $x * $x;
            }
            $den = $m * $sxx - $sx * $sx;
            if ($den != 0.0) {
                $slope = ($m * $sxy - $sx * $sy) / $den;
                $intercept = ($sy - $slope * $sx) / $m;
                $meanY = $sy / $m;
                $ssTot = $ssRes = 0.0;
                foreach ($completeIdx as $x) {
                    $ssTot += ($values[$x] - $meanY) ** 2;
                    $ssRes += ($values[$x] - ($intercept + $slope * $x)) ** 2;
                }
                $forecast = [
                    'slope' => $slope,
                    'intercept' => $intercept,
                    'current' => in_array($currentKey, $keys, true) ? max(0.0, $intercept + $slope * ($n - 1)) : null,
                    'next' => max(0.0, $intercept + $slope * $n),
                    'reliable' => $m >= 4,
                    'r2' => $ssTot > 0 ? max(0.0, 1 - $ssRes / $ssTot) : 0.0,
                ];
            }
        }

        // Croissance entre les deux derniers mois complets.
        $growth = null;
        if ($m >= 2) {
            $a = $values[$completeIdx[$m - 2]];
            $b = $values[$completeIdx[$m - 1]];
            $growth = $a > 0 ? round(($b - $a) / $a * 100, 1) : null;
        }

        $bestIdx = $n > 0 ? array_search(max($values), $values, true) : false;

        return [
            'keys' => $keys,
            'labels' => array_values($labels),
            'values' => $values,
            'counts' => array_values($cnt),
            'ma' => $ma,
            'currentIndex' => array_search($currentKey, $keys, true),
            'forecast' => $forecast,
            'growth' => $growth,
            'best' => $bestIdx !== false && max($values) > 0 ? ['label' => array_values($labels)[$bestIdx], 'value' => $values[$bestIdx]] : null,
            'nextLabel' => self::monthLabel(strtotime('first day of next month')),
        ];
    }

    private static function monthLabel(int $ts): string
    {
        $names = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        return $names[(int) date('n', $ts)] . ' ' . date('y', $ts);
    }

    /** Objectif vs collecté, et projection jusqu'à la date de l'événement. */
    private static function eventsProgress(PDO $db): array
    {
        $rows = $db->query(
            "SELECT e.id, e.titre, e.event_date, e.goal_amount,
                    COALESCE(SUM(CASE WHEN d.status = 'confirmed' THEN d.montant END), 0) AS collected,
                    COUNT(CASE WHEN d.status = 'confirmed' THEN 1 END) AS gifts,
                    MIN(CASE WHEN d.status = 'confirmed' THEN COALESCE(d.confirmed_at, d.created_at) END) AS first_gift
             FROM evenements e LEFT JOIN dons d ON d.evenement_id = e.id
             WHERE e.status = 'published' AND e.goal_amount IS NOT NULL AND e.goal_amount > 0
             GROUP BY e.id, e.titre, e.event_date, e.goal_amount
             ORDER BY e.event_date DESC LIMIT 12"
        )->fetchAll();

        $out = [];
        $now = time();
        foreach ($rows as $r) {
            $goal = (float) $r['goal_amount'];
            $collected = (float) $r['collected'];
            $pct = $goal > 0 ? $collected / $goal * 100 : 0;
            $eventTs = strtotime((string) $r['event_date']);
            $daysLeft = (int) ceil(($eventTs - $now) / 86400);
            $status = 'none';
            $projected = null;
            $perDayNeeded = null;

            if ($collected >= $goal) {
                $status = 'reached';
            } elseif ($daysLeft <= 0) {
                $status = 'missed';
            } else {
                $perDayNeeded = ($goal - $collected) / $daysLeft;
                if ($r['first_gift'] !== null) {
                    $elapsed = max(1.0, ($now - strtotime((string) $r['first_gift'])) / 86400);
                    $projected = $collected + ($collected / $elapsed) * $daysLeft;
                    $status = $projected >= $goal ? 'on_track' : ($projected >= 0.6 * $goal ? 'watch' : 'risk');
                } else {
                    $status = 'risk';
                }
            }

            $out[] = [
                'id' => (int) $r['id'],
                'titre' => $r['titre'],
                'event_date' => $r['event_date'],
                'goal' => $goal,
                'collected' => $collected,
                'pct' => $pct,
                'gifts' => (int) $r['gifts'],
                'daysLeft' => $daysLeft,
                'projected' => $projected,
                'perDayNeeded' => $perDayNeeded,
                'status' => $status,
            ];
        }
        return $out;
    }

    private static function sources(array $rows): array
    {
        $by = [];
        foreach ($rows as $r) {
            if ($r['sponsor_id'] !== null) {
                $label = 'Sponsors';
            } elseif ($r['provider'] !== null) {
                $label = 'En ligne (' . ucfirst((string) $r['provider']) . ')';
            } else {
                $label = 'Saisie / confirmation manuelle';
            }
            $by[$label] = ($by[$label] ?? 0.0) + (float) $r['montant'];
        }
        arsort($by);
        $out = [];
        foreach ($by as $label => $value) {
            $out[] = ['label' => $label, 'value' => $value];
        }
        return $out;
    }

    private static function tiers(array $amounts): array
    {
        $out = [];
        foreach (self::TIERS as $t) {
            $out[$t['key']] = ['label' => $t['label'], 'count' => 0, 'value' => 0.0];
        }
        foreach ($amounts as $a) {
            foreach (self::TIERS as $t) {
                if ($a < $t['max']) {
                    $out[$t['key']]['count']++;
                    $out[$t['key']]['value'] += $a;
                    break;
                }
            }
        }
        return array_values($out);
    }

    private static function topDonors(array $rows, float $total): array
    {
        $by = [];
        foreach ($rows as $r) {
            $k = self::donorKey($r);
            $by[$k] ??= ['name' => $r['donor_name'], 'sponsor' => $r['sponsor_id'] !== null, 'total' => 0.0, 'gifts' => 0, 'last' => null];
            $by[$k]['total'] += (float) $r['montant'];
            $by[$k]['gifts']++;
            $by[$k]['last'] = $r['dt'];
        }
        usort($by, static fn($a, $b) => $b['total'] <=> $a['total']);
        $top = array_slice($by, 0, 5);
        foreach ($top as &$t) {
            $t['share'] = $total > 0 ? $t['total'] / $total * 100 : 0;
        }
        return $top;
    }

    /** Dons atypiques : montant > moyenne + 2 écarts-types (au moins 8 dons pour être pertinent). */
    private static function anomalies(array $rows, array $amounts): array
    {
        $n = count($amounts);
        if ($n < 8) {
            return [];
        }
        $mean = array_sum($amounts) / $n;
        $var = 0.0;
        foreach ($amounts as $a) {
            $var += ($a - $mean) ** 2;
        }
        $sd = sqrt($var / $n);
        if ($sd <= 0) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $z = ((float) $r['montant'] - $mean) / $sd;
            if ($z >= 2.0) {
                $out[] = ['id' => (int) $r['id'], 'name' => $r['donor_name'], 'amount' => (float) $r['montant'], 'date' => $r['dt'], 'z' => round($z, 1)];
            }
        }
        usort($out, static fn($a, $b) => $b['amount'] <=> $a['amount']);
        return array_slice($out, 0, 5);
    }

    private static function weekdays(array $rows): array
    {
        $names = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
        $sum = array_fill(1, 7, 0.0);
        foreach ($rows as $r) {
            $sum[(int) date('N', strtotime((string) $r['dt']))] += (float) $r['montant'];
        }
        $out = [];
        foreach ($names as $i => $label) {
            $out[] = ['label' => $label, 'value' => $sum[$i]];
        }
        return $out;
    }

    /** Recommandations en français, générées par règles à partir des indicateurs. */
    private static function insights(array $d, float $total, int $count): array
    {
        $in = [];
        $k = $d['kpi'];
        $m = $d['monthly'];
        $money = static fn($v) => number_format((float) $v, 2, ',', ' ') . ' TND';

        if ($count === 0) {
            return [['type' => 'info', 'text' => 'Aucun don confirmé sur la période : les indicateurs apparaîtront dès les premiers dons.']];
        }

        if ($m['growth'] !== null) {
            if ($m['growth'] >= 10) {
                $in[] = ['type' => 'good', 'text' => 'Les dons progressent de ' . $m['growth'] . ' % entre les deux derniers mois complets : poursuivez les actions de communication en cours.'];
            } elseif ($m['growth'] <= -10) {
                $in[] = ['type' => 'warn', 'text' => 'Les dons reculent de ' . abs($m['growth']) . ' % entre les deux derniers mois complets : une relance des donateurs (e-mail, blog, événement) est conseillée.'];
            } else {
                $in[] = ['type' => 'info', 'text' => 'Les dons sont stables (' . ($m['growth'] > 0 ? '+' : '') . $m['growth'] . ' % sur le dernier mois complet).'];
            }
        }

        if ($m['forecast']['next'] !== null) {
            $txt = 'Prévision pour ' . $m['nextLabel'] . ' : environ ' . $money($m['forecast']['next']) . ' (tendance linéaire, ' . ($m['forecast']['reliable'] ? 'fiabilité correcte' : 'peu d\'historique : indicatif') . ').';
            $in[] = ['type' => 'info', 'text' => $txt];
        }

        if ($k['pending'] > 0) {
            $in[] = ['type' => 'warn', 'text' => $k['pending'] . ' don(s) en attente pour ' . $money($k['pendingAmount']) . ' : à confirmer ou relancer pour ne pas perdre de collecte.'];
        }

        if (count($d['topDonors']) >= 3 && $total > 0) {
            $share = array_sum(array_map(static fn($t) => $t['total'], array_slice($d['topDonors'], 0, 3))) / $total * 100;
            if ($share >= 60 && $k['donors'] >= 4) {
                $in[] = ['type' => 'warn', 'text' => 'Concentration élevée : les 3 premiers donateurs représentent ' . round($share) . ' % du total. Diversifier la base de donateurs réduit le risque.'];
            }
        }

        if ($k['donors'] >= 5) {
            if ($k['retention'] < 20) {
                $in[] = ['type' => 'warn', 'text' => 'Seuls ' . $k['retention'] . ' % des donateurs ont donné plusieurs fois : un message de remerciement et une invitation à un prochain événement favorisent la fidélisation.'];
            } elseif ($k['retention'] >= 40) {
                $in[] = ['type' => 'good', 'text' => $k['retention'] . ' % de donateurs fidèles (2 dons ou plus) : excellente fidélisation.'];
            }
        }

        if ($d['anomalies'] !== []) {
            $a = $d['anomalies'][0];
            $in[] = ['type' => 'info', 'text' => count($d['anomalies']) . ' don(s) atypiquement élevé(s), dont ' . $money($a['amount']) . ' de ' . $a['name'] . ' : pensez à un remerciement personnalisé.'];
        }

        $risk = array_filter($d['events'], static fn($e) => $e['status'] === 'risk' && $e['daysLeft'] > 0 && $e['daysLeft'] <= 45);
        if ($risk !== []) {
            $first = array_values($risk)[0];
            $in[] = ['type' => 'warn', 'text' => 'Objectif à risque : « ' . $first['titre'] . ' » (' . round($first['pct']) . ' % atteint, J-' . $first['daysLeft'] . '). Il faudrait ' . $money($first['perDayNeeded']) . ' par jour pour y arriver.'];
        }

        if ($k['confirmRate'] > 0 && $k['confirmRate'] < 70) {
            $in[] = ['type' => 'warn', 'text' => 'Taux de confirmation de ' . $k['confirmRate'] . ' % : beaucoup de dons restent en attente ou refusés ; vérifiez le parcours de paiement.'];
        }

        return $in;
    }
}
