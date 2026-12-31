<?php

namespace App\Core;

/**
 * Générateur PDF minimaliste (une ou plusieurs pages A4), sans dépendance.
 * Polices standard Helvetica / Helvetica-Bold, encodage WinAnsi (français complet).
 * Coordonnées en points, origine en HAUT à gauche (converties en interne).
 */
final class SimplePdf
{
    public const W = 595.28;
    public const H = 841.89;

    private const REG = [32 => 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015,
        667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611,
        278, 278, 278, 469, 556, 333,
        556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500,
        334, 260, 334, 584];

    private const BOLD = [32 => 278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975,
        722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611,
        333, 278, 333, 584, 556, 333,
        556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500,
        389, 280, 389, 584];

    /** @var string[] contenu de chaque page */
    private array $pages = [];
    private string $buf = '';

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        if ($this->buf !== '' || $this->pages !== []) {
            $this->pages[] = $this->buf;
        }
        $this->buf = '';
    }

    /** UTF-8 → Windows-1252 (caractères hors table remplacés). */
    private static function enc(string $s): string
    {
        $s = strtr($s, ["\u{202F}" => ' ', "\u{00A0}" => ' ', "\u{2019}" => "'", "\u{2018}" => "'", "\u{2011}" => '-']);
        $out = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        return is_string($out) ? $out : $s;
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    private static function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
    }

    private static function rgb(array $c): string
    {
        return self::num($c[0] / 255) . ' ' . self::num($c[1] / 255) . ' ' . self::num($c[2] / 255);
    }

    public function width(string $text, float $size, bool $bold = false): float
    {
        $table = $bold ? self::BOLD : self::REG;
        $ascii = strtr($text, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'É' => 'E', 'È' => 'E', 'À' => 'A', 'Ç' => 'C',
            "\u{2019}" => "'", "\u{202F}" => ' ', "\u{00A0}" => ' ', 'œ' => 'oe', '€' => 'E', '·' => '.', '—' => '-', '–' => '-']);
        $w = 0;
        $len = strlen($ascii);
        for ($i = 0; $i < $len; $i++) {
            $w += $table[ord($ascii[$i])] ?? 556;
        }
        return $w * $size / 1000;
    }

    public function text(float $x, float $yTop, string $text, float $size = 11, bool $bold = false, array $color = [20, 38, 61], string $align = 'L'): void
    {
        if ($align === 'R') {
            $x -= $this->width($text, $size, $bold);
        } elseif ($align === 'C') {
            $x -= $this->width($text, $size, $bold) / 2;
        }
        $y = self::H - $yTop - $size * 0.8;
        $this->buf .= sprintf(
            "BT /%s %s Tf %s rg %s %s Td (%s) Tj ET\n",
            $bold ? 'F2' : 'F1', self::num($size), self::rgb($color), self::num($x), self::num($y), self::esc(self::enc($text))
        );
    }

    /** Texte sur plusieurs lignes, retourne la hauteur utilisée. */
    public function paragraph(float $x, float $yTop, float $maxWidth, string $text, float $size = 10, bool $bold = false, array $color = [20, 38, 61], float $lead = 1.4): float
    {
        $lines = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $para) {
            $line = '';
            foreach (preg_split('/\s+/u', $para, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                $try = $line === '' ? $word : $line . ' ' . $word;
                if ($this->width($try, $size, $bold) > $maxWidth && $line !== '') {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $try;
                }
            }
            $lines[] = $line;
        }
        $y = $yTop;
        foreach ($lines as $l) {
            $this->text($x, $y, $l, $size, $bold, $color);
            $y += $size * $lead;
        }
        return $y - $yTop;
    }

    public function rect(float $x, float $yTop, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lineWidth = 0.8): void
    {
        $y = self::H - $yTop - $h;
        $ops = '';
        if ($fill !== null) {
            $ops .= self::rgb($fill) . ' rg ';
        }
        if ($stroke !== null) {
            $ops .= self::rgb($stroke) . ' RG ' . self::num($lineWidth) . ' w ';
        }
        $paint = $fill !== null && $stroke !== null ? 'B' : ($fill !== null ? 'f' : 'S');
        $this->buf .= sprintf("%s%s %s %s %s re %s\n", $ops, self::num($x), self::num($y), self::num($w), self::num($h), $paint);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [230, 236, 246], float $lineWidth = 0.8, bool $dashed = false): void
    {
        $this->buf .= sprintf(
            "%s RG %s w %s%s %s m %s %s l S%s\n",
            self::rgb($color), self::num($lineWidth), $dashed ? '[3 3] 0 d ' : '',
            self::num($x1), self::num(self::H - $y1), self::num($x2), self::num(self::H - $y2), $dashed ? ' [] 0 d' : ''
        );
    }

    public function circle(float $cx, float $cyTop, float $r, array $fill): void
    {
        $k = 0.5523 * $r;
        $cy = self::H - $cyTop;
        $n = [self::class, 'num'];
        $this->buf .= self::rgb($fill) . ' rg '
            . $n($cx + $r) . ' ' . $n($cy) . ' m '
            . $n($cx + $r) . ' ' . $n($cy + $k) . ' ' . $n($cx + $k) . ' ' . $n($cy + $r) . ' ' . $n($cx) . ' ' . $n($cy + $r) . ' c '
            . $n($cx - $k) . ' ' . $n($cy + $r) . ' ' . $n($cx - $r) . ' ' . $n($cy + $k) . ' ' . $n($cx - $r) . ' ' . $n($cy) . ' c '
            . $n($cx - $r) . ' ' . $n($cy - $k) . ' ' . $n($cx - $k) . ' ' . $n($cy - $r) . ' ' . $n($cx) . ' ' . $n($cy - $r) . ' c '
            . $n($cx + $k) . ' ' . $n($cy - $r) . ' ' . $n($cx + $r) . ' ' . $n($cy - $k) . ' ' . $n($cx + $r) . ' ' . $n($cy) . " c f\n";
    }

    public function output(string $title = '', string $author = 'VIE'): string
    {
        $pages = $this->pages;
        $pages[] = $this->buf;

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $count = count($pages);
        for ($i = 0; $i < $count; $i++) {
            $kids[] = (5 + $i * 2) . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $count . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($pages as $i => $content) {
            $pageId = 5 + $i * 2;
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::num(self::W) . ' ' . self::num(self::H)
                . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($pageId + 1) . ' 0 R >>';
            $objects[$pageId + 1] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }
        $infoId = 5 + $count * 2;
        $objects[$infoId] = '<< /Title (' . self::esc(self::enc($title)) . ') /Author (' . self::esc(self::enc($author)) . ') /Producer (VIE) /CreationDate (D:' . date('YmdHis') . ') >>';

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($out);
            $out .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $out .= sprintf("%010d 00000 n \n", $off);
        }
        $out .= "trailer\n<< /Size " . (count($objects) + 1) . ' /Root 1 0 R /Info ' . $infoId . " 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $out;
    }
}
