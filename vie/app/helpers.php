<?php
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function navActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}

function roleLabel(string $role): string
{
    $labels = [
        'admin' => 'Administrateur',
        'medecin' => 'Médecin',
        'patient' => 'Patient',
        'proche' => 'Proche autorisé',
    ];
    return $labels[$role] ?? 'Invité';
}

function statusLabel(string $status): string
{
    $labels = [
        'active' => 'Actif',
        'inactive' => 'Inactif',
        'blocked' => 'Bloqué',
    ];
    return $labels[$status] ?? $status;
}

function statusBadge(string $status): string
{
    $classes = [
        'active' => 'b-green',
        'inactive' => 'b-amber',
        'blocked' => 'b-red',
    ];
    return $classes[$status] ?? 'b-gray';
}

function roleBadge(string $role): string
{
    $classes = [
        'admin' => 'b-gray',
        'medecin' => 'b-violet',
        'patient' => 'b-pink',
        'proche' => 'b-blue',
    ];
    return $classes[$role] ?? 'b-gray';
}

function avatarClass(string $role): string
{
    $classes = [
        'admin' => 'av-navy',
        'medecin' => 'av-violet',
        'patient' => 'av-pink',
        'proche' => 'av-blue',
    ];
    return $classes[$role] ?? 'av-navy';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : '?';
}

function formatDate(?string $value, bool $withTime = false): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    try {
        $date = new DateTimeImmutable($value);
    } catch (Exception $e) {
        return '—';
    }
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $text = $date->format('d') . ' ' . $months[(int) $date->format('n') - 1] . ' ' . $date->format('Y');
    return $withTime ? $text . ', ' . $date->format('H:i') : $text;
}

function fieldError(array $errors, string $key): string
{
    if (!isset($errors[$key])) {
        return '';
    }
    return '<p class="field-error" role="alert">' . e($errors[$key]) . '</p>';
}

function hasError(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' has-error' : '';
}

function formatMoney($value): string
{
    return number_format((float) $value, 2, ',', ' ') . ' TND';
}

function formatDateTime(?string $value): string
{
    return formatDate($value, true);
}

function eventTypeLabel(string $type): string
{
    return \App\Core\FundingValidator::EVENT_TYPES[$type] ?? $type;
}

function eventStatusLabel(string $status): string
{
    $labels = ['pending' => 'En attente', 'published' => 'Publié', 'rejected' => 'Refusé', 'cancelled' => 'Annulé'];
    return $labels[$status] ?? $status;
}

function eventStatusBadge(string $status): string
{
    $classes = ['pending' => 'b-amber', 'published' => 'b-green', 'rejected' => 'b-red', 'cancelled' => 'b-gray'];
    return $classes[$status] ?? 'b-gray';
}

function sponsorStatusLabel(string $status): string
{
    return $status === 'active' ? 'Actif' : 'Inactif';
}

function sponsorStatusBadge(string $status): string
{
    return $status === 'active' ? 'b-green' : 'b-gray';
}

function donationStatusLabel(string $status): string
{
    $labels = ['pending' => 'En attente', 'confirmed' => 'Confirmé', 'rejected' => 'Refusé'];
    return $labels[$status] ?? $status;
}

function donationStatusBadge(string $status): string
{
    $classes = ['pending' => 'b-amber', 'confirmed' => 'b-green', 'rejected' => 'b-red'];
    return $classes[$status] ?? 'b-gray';
}

function dayNumber(string $value): string
{
    try {
        return (new DateTimeImmutable($value))->format('d');
    } catch (Exception $e) {
        return '--';
    }
}

function monthShort(string $value): string
{
    $months = ['JANV', 'FÉVR', 'MARS', 'AVR', 'MAI', 'JUIN', 'JUIL', 'AOÛT', 'SEPT', 'OCT', 'NOV', 'DÉC'];
    try {
        return $months[(int) (new DateTimeImmutable($value))->format('n') - 1];
    } catch (Exception $e) {
        return '---';
    }
}

function seatsLeft(array $event): ?int
{
    if (!isset($event['capacite']) || $event['capacite'] === null) {
        return null;
    }
    return max(0, (int) $event['capacite'] - (int) ($event['registered'] ?? 0));
}

function seatsLabel(array $event): string
{
    $left = seatsLeft($event);
    if ($left === null) {
        return (int) ($event['registered'] ?? 0) . ' inscrit(s) · places illimitées';
    }
    if ($left === 0) {
        return 'Complet (' . (int) $event['capacite'] . ' places)';
    }
    return $left . ' place(s) restante(s) sur ' . (int) $event['capacite'];
}

function goalPercent($collected, $goal): int
{
    $goal = (float) $goal;
    if ($goal <= 0) {
        return 0;
    }
    return (int) min(100, round((float) $collected / $goal * 100));
}

function appointmentStatusLabel(string $s): string
{
    $l = ['pending' => 'En attente', 'confirmed' => 'Confirmé', 'declined' => 'Refusé', 'cancelled' => 'Annulé', 'done' => 'Terminé'];
    return $l[$s] ?? $s;
}

function appointmentStatusBadge(string $s): string
{
    $c = ['pending' => 'b-amber', 'confirmed' => 'b-green', 'declined' => 'b-red', 'cancelled' => 'b-gray', 'done' => 'b-blue'];
    return $c[$s] ?? 'b-gray';
}

function modeLabel(string $m): string
{
    return $m === 'teleconsultation' ? 'Téléconsultation' : 'En cabinet';
}

/** N° de reçu : REC-AAAA-000123 (année de création du don). */
function donationReceiptNumber(array $don): string
{
    return 'REC-' . date('Y', strtotime((string) $don['created_at'])) . '-' . str_pad((string) $don['id'], 6, '0', STR_PAD_LEFT);
}

/** Code d'authenticité du reçu (HMAC) : permet de vérifier qu'un PDF n'a pas été falsifié. */
function donationReceiptCode(array $don): string
{
    $config = require __DIR__ . '/../config.php';
    $secret = (string) ($config['receipt_secret'] ?? '');
    if ($secret === '') {
        $secret = hash('sha256', 'vie-receipt|' . ($config['db']['name'] ?? '') . '|' . ($config['db']['pass'] ?? ''));
    }
    $payload = donationReceiptNumber($don) . '|' . number_format((float) $don['montant'], 3, '.', '') . '|' . ($don['confirmed_at'] ?? '');
    return 'VIE-' . strtoupper(substr(hash_hmac('sha256', $payload, $secret), 0, 10));
}

/** Nombre entier (0 à 999 999 999) en lettres, français. */
function frenchNumberWords(int $n): string
{
    if ($n === 0) {
        return 'zéro';
    }
    $units = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize'];
    $tens = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    $below100 = function (int $x, bool $final) use ($units, $tens): string {
        if ($x < 17) {
            return $units[$x];
        }
        if ($x < 20) {
            return 'dix-' . $units[$x - 10];
        }
        $t = intdiv($x, 10);
        $u = $x % 10;
        if ($t === 7 || $t === 9) {
            $base = $t === 7 ? 'soixante' : 'quatre-vingt';
            $rest = 10 + $u;
            if ($t === 7) {
                return $base . ($rest === 11 ? ' et onze' : '-' . ($rest < 17 ? $units[$rest] : 'dix-' . $units[$rest - 10]));
            }
            return $base . '-' . ($rest < 17 ? $units[$rest] : 'dix-' . $units[$rest - 10]);
        }
        if ($t === 8) {
            return $u === 0 ? ($final ? 'quatre-vingts' : 'quatre-vingt') : 'quatre-vingt-' . $units[$u];
        }
        $w = $tens[$t];
        if ($u === 0) {
            return $w;
        }
        return $w . ($u === 1 ? ' et un' : '-' . $units[$u]);
    };

    $below1000 = function (int $x, bool $final) use ($below100, $units): string {
        $h = intdiv($x, 100);
        $r = $x % 100;
        $out = '';
        if ($h > 0) {
            $out = ($h === 1 ? 'cent' : $units[$h] . ' cent') . ($h > 1 && $r === 0 && $final ? 's' : '');
        }
        if ($r > 0) {
            $out .= ($out !== '' ? ' ' : '') . $below100($r, $final);
        }
        return $out;
    };

    $parts = [];
    $millions = intdiv($n, 1000000);
    $thousands = intdiv($n % 1000000, 1000);
    $rest = $n % 1000;
    if ($millions > 0) {
        $parts[] = $below1000($millions, false) . ' million' . ($millions > 1 ? 's' : '');
    }
    if ($thousands > 0) {
        $parts[] = ($thousands === 1 ? '' : $below1000($thousands, false) . ' ') . 'mille';
    }
    if ($rest > 0) {
        $parts[] = $below1000($rest, true);
    }
    return trim(implode(' ', $parts));
}

/** Montant en lettres : « cent vingt dinars et cinq cents millimes ». */
function amountInWords($amount): string
{
    $millimes = (int) round(((float) $amount) * 1000);
    $dinars = intdiv($millimes, 1000);
    $rest = $millimes % 1000;
    $out = frenchNumberWords($dinars) . ' dinar' . ($dinars > 1 ? 's' : '');
    if ($rest > 0) {
        $out .= ' et ' . frenchNumberWords($rest) . ' millime' . ($rest > 1 ? 's' : '');
    }
    return $out;
}

function gravityLabel(int $level): string
{
    $l = [1 => 'Faible', 2 => 'Modéré', 3 => 'Élevé', 4 => 'Critique'];
    return $l[$level] ?? 'Faible';
}

/** Jauge de gravité à 4 segments : « Élevé (3/4) ». */
function gravityGauge(int $level): string
{
    $level = max(1, min(4, $level));
    $bars = '';
    for ($i = 1; $i <= 4; $i++) {
        $bars .= '<i' . ($i <= $level ? ' class="on"' : '') . '></i>';
    }
    return '<span class="gauge g-' . $level . '" title="Gravité ' . $level . '/4">'
        . '<span class="gauge-bars" aria-hidden="true">' . $bars . '</span>'
        . '<span class="gauge-text">' . e(gravityLabel($level)) . ' (' . $level . '/4)</span></span>';
}

function evolutionLabel(string $s): string
{
    $l = ['initial' => 'Initial', 'amelioration' => 'Amélioration', 'stable' => 'Stable', 'aggravation' => 'Aggravation'];
    return $l[$s] ?? $s;
}

function evolutionBadge(string $s): string
{
    $c = ['initial' => 'b-gray', 'amelioration' => 'b-green', 'stable' => 'b-blue', 'aggravation' => 'b-red'];
    return $c[$s] ?? 'b-gray';
}

/** « +1 niveau », « −2 niveaux », « inchangé » : écart de gravité entre deux fiches. */
function gravityDeltaLabel(int $delta): string
{
    if ($delta === 0) {
        return 'inchangé';
    }
    $n = abs($delta);
    return ($delta > 0 ? '+' : '−') . $n . ' niveau' . ($n > 1 ? 'x' : '');
}

/** Taille lisible d'un fichier : « 340 Ko », « 2,4 Mo ». */
function formatFileSize(int $bytes): string
{
    if ($bytes >= 1048576) {
        return str_replace('.', ',', (string) round($bytes / 1048576, 1)) . ' Mo';
    }
    return max(1, (int) round($bytes / 1024)) . ' Ko';
}
