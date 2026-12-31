<?php

namespace App\Core;

/** Graphiques SVG générés côté serveur (aucun script : compatible avec la CSP « script-src self »). */
final class SvgChart
{
    public const PALETTE = ['#2C92E5', '#ED1F9E', '#6E4BD8', '#1E9E5C', '#C98507', '#1B3B5A'];

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    private static function short(float $v): string
    {
        if ($v >= 1000000) {
            return rtrim(rtrim(number_format($v / 1000000, 1, ',', ''), '0'), ',') . ' M';
        }
        if ($v >= 1000) {
            return rtrim(rtrim(number_format($v / 1000, 1, ',', ''), '0'), ',') . ' k';
        }
        return number_format($v, 0, ',', '');
    }

    private static function niceMax(float $max): float
    {
        if ($max <= 0) {
            return 100.0;
        }
        $exp = floor(log10($max));
        $base = 10 ** $exp;
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($max <= $m * $base) {
                return $m * $base;
            }
        }
        return 10 * $base;
    }

    /**
     * Histogramme mensuel + moyenne mobile (ligne) + prévision (barres pointillées).
     *
     * @param string[] $labels
     * @param float[]  $values
     * @param array<int,?float> $ma
     * @param array<int,?float> $forecastPoints  index => valeur prévue (barres supplémentaires pointillées)
     */
    public static function monthlyCombo(array $labels, array $values, array $ma, ?int $currentIndex, array $extraLabels = [], array $extraValues = []): string
    {
        $w = 760;
        $h = 300;
        $padL = 52;
        $padR = 16;
        $padT = 16;
        $padB = 38;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;

        $allLabels = array_merge($labels, $extraLabels);
        $n = count($allLabels);
        $max = self::niceMax(max(array_merge([0.0], $values, $extraValues, array_map('floatval', array_filter($ma, static fn($v) => $v !== null)))));
        $slot = $plotW / max(1, $n);
        $barW = min(34, $slot * 0.62);

        $svg = '<svg class="chart-svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Dons confirmés par mois" xmlns="http://www.w3.org/2000/svg">';
        for ($i = 0; $i <= 4; $i++) {
            $y = $padT + $plotH - ($plotH * $i / 4);
            $svg .= '<line x1="' . $padL . '" y1="' . round($y, 1) . '" x2="' . ($w - $padR) . '" y2="' . round($y, 1) . '" stroke="#E6ECF6" stroke-width="1"/>';
            $svg .= '<text x="' . ($padL - 8) . '" y="' . round($y + 4, 1) . '" text-anchor="end" font-size="11" fill="#7A8CA3">' . self::e(self::short($max * $i / 4)) . '</text>';
        }

        $step = $n > 14 ? 2 : 1;
        foreach ($allLabels as $i => $label) {
            $cx = $padL + $slot * $i + $slot / 2;
            $isExtra = $i >= count($labels);
            $v = $isExtra ? (float) ($extraValues[$i - count($labels)] ?? 0) : (float) $values[$i];
            $bh = $max > 0 ? $plotH * $v / $max : 0;
            $x = $cx - $barW / 2;
            $y = $padT + $plotH - $bh;
            $tip = $label . ' : ' . number_format($v, 2, ',', ' ') . ' TND' . ($isExtra ? ' (prévision)' : ($i === $currentIndex ? ' (mois en cours)' : ''));
            if ($isExtra) {
                $svg .= '<g><title>' . self::e($tip) . '</title><rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barW, 1) . '" height="' . round(max($bh, 1), 1) . '" rx="5" fill="#FCE8F2" stroke="#ED1F9E" stroke-width="1.5" stroke-dasharray="4 3"/></g>';
            } else {
                $svg .= '<g><title>' . self::e($tip) . '</title><rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barW, 1) . '" height="' . round(max($bh, $v > 0 ? 1 : 0), 1) . '" rx="5" fill="#2C92E5"' . ($i === $currentIndex ? ' fill-opacity="0.55"' : '') . '/></g>';
            }
            if ($i % $step === 0) {
                $svg .= '<text x="' . round($cx, 1) . '" y="' . ($h - 14) . '" text-anchor="middle" font-size="11" fill="#7A8CA3">' . self::e($label) . '</text>';
            }
        }

        // Moyenne mobile
        $pts = [];
        foreach ($ma as $i => $v) {
            if ($v === null) {
                continue;
            }
            $pts[] = [$padL + $slot * $i + $slot / 2, $padT + $plotH - ($max > 0 ? $plotH * (float) $v / $max : 0), (float) $v];
        }
        if (count($pts) >= 2) {
            $d = '';
            foreach ($pts as $k => $p) {
                $d .= ($k === 0 ? 'M' : 'L') . round($p[0], 1) . ' ' . round($p[1], 1) . ' ';
            }
            $svg .= '<path d="' . trim($d) . '" fill="none" stroke="#6E4BD8" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
            foreach ($pts as $p) {
                $svg .= '<circle cx="' . round($p[0], 1) . '" cy="' . round($p[1], 1) . '" r="3.5" fill="#fff" stroke="#6E4BD8" stroke-width="2"><title>Moyenne mobile 3 mois : ' . self::e(number_format($p[2], 2, ',', ' ')) . ' TND</title></circle>';
            }
        }

        return $svg . '</svg>';
    }

    /**
     * Anneau (donut) avec total au centre.
     *
     * @param array<int,array{label:string,value:float}> $segments
     */
    public static function donut(array $segments, string $centerTop, string $centerBottom): string
    {
        $total = array_sum(array_map(static fn($s) => (float) $s['value'], $segments));
        $size = 200;
        $c = $size / 2;
        $r = 78;
        $stroke = 28;
        $circ = 2 * M_PI * $r;

        $svg = '<svg class="donut-svg" viewBox="0 0 ' . $size . ' ' . $size . '" role="img" aria-label="Répartition" xmlns="http://www.w3.org/2000/svg">';
        $svg .= '<circle cx="' . $c . '" cy="' . $c . '" r="' . $r . '" fill="none" stroke="#F4F7FE" stroke-width="' . $stroke . '"/>';
        $offset = 0.0;
        if ($total > 0) {
            foreach ($segments as $i => $s) {
                $len = (float) $s['value'] / $total * $circ;
                if ($len <= 0) {
                    continue;
                }
                $svg .= '<circle cx="' . $c . '" cy="' . $c . '" r="' . $r . '" fill="none" stroke="' . self::PALETTE[$i % count(self::PALETTE)] . '" stroke-width="' . $stroke . '"'
                    . ' stroke-dasharray="' . round(max($len - 1.5, 0.5), 2) . ' ' . round($circ - max($len - 1.5, 0.5), 2) . '" stroke-dashoffset="' . round(-$offset, 2) . '"'
                    . ' transform="rotate(-90 ' . $c . ' ' . $c . ')"><title>' . self::e($s['label'] . ' : ' . number_format((float) $s['value'], 2, ',', ' ') . ' TND (' . round($s['value'] / $total * 100) . ' %)') . '</title></circle>';
                $offset += $len;
            }
        }
        $fontSize = mb_strlen($centerTop) > 9 ? 13 : (mb_strlen($centerTop) > 6 ? 17 : 24);
        $svg .= '<text x="' . $c . '" y="' . ($c - 2) . '" text-anchor="middle" font-size="' . $fontSize . '" font-weight="800" fill="#14263D">' . self::e($centerTop) . '</text>';
        $svg .= '<text x="' . $c . '" y="' . ($c + 18) . '" text-anchor="middle" font-size="11" fill="#7A8CA3">' . self::e($centerBottom) . '</text>';
        return $svg . '</svg>';
    }

    /** Barres horizontales simples (jours de la semaine). */
    public static function weekdayBars(array $items): string
    {
        $w = 360;
        $rowH = 26;
        $h = count($items) * $rowH + 6;
        $max = max(array_merge([0.0], array_map(static fn($i) => (float) $i['value'], $items)));
        $svg = '<svg class="chart-svg" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Dons par jour de la semaine" xmlns="http://www.w3.org/2000/svg">';
        foreach ($items as $i => $it) {
            $y = 3 + $i * $rowH;
            $bw = $max > 0 ? (($w - 150) * (float) $it['value'] / $max) : 0;
            $svg .= '<text x="0" y="' . ($y + 16) . '" font-size="12" fill="#7A8CA3">' . self::e($it['label']) . '</text>';
            $svg .= '<rect x="40" y="' . $y . '" width="' . round(max($bw, $it['value'] > 0 ? 2 : 0), 1) . '" height="18" rx="6" fill="' . ((float) $it['value'] === $max && $max > 0 ? '#ED1F9E' : '#2C92E5') . '"><title>' . self::e($it['label'] . ' : ' . number_format((float) $it['value'], 2, ',', ' ') . ' TND') . '</title></rect>';
            $svg .= '<text x="' . round(46 + $bw, 1) . '" y="' . ($y + 14) . '" font-size="11" fill="#14263D">' . self::e(self::short((float) $it['value'])) . '</text>';
        }
        return $svg . '</svg>';
    }
}
