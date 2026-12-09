<?php

namespace App\Core;

final class FundingValidator
{
    public const EVENT_TYPES = [
        'sensibilisation' => 'Sensibilisation',
        'depistage' => 'Dépistage',
        'conference' => 'Conférence',
        'collecte' => 'Collecte de fonds',
        'autre' => 'Autre',
    ];
    public const EVENT_STATUSES = ['pending', 'published', 'rejected', 'cancelled'];
    public const SPONSOR_STATUSES = ['active', 'inactive'];
    public const DONATION_STATUSES = ['pending', 'confirmed', 'rejected'];
    public const MAX_AMOUNT = 1000000;
    public const MIN_AMOUNT = 1;

    public static function title(string $value): ?string
    {
        $length = mb_strlen($value);
        if ($length < 3 || $length > 150) {
            return 'Titre : entre 3 et 150 caractères.';
        }
        return null;
    }

    public static function description(string $value): ?string
    {
        $length = mb_strlen($value);
        if ($length < 10 || $length > 2000) {
            return 'Description : entre 10 et 2000 caractères.';
        }
        return null;
    }

    public static function place(string $value): ?string
    {
        $length = mb_strlen($value);
        if ($length < 2 || $length > 150) {
            return 'Lieu : entre 2 et 150 caractères.';
        }
        return null;
    }

    public static function eventType(string $value): ?string
    {
        return array_key_exists($value, self::EVENT_TYPES) ? null : 'Choisissez un type d\'événement.';
    }

    public static function dateTime(string $value, bool $mustBeFuture): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        if ($date === false || $date->format('Y-m-d\TH:i') !== $value) {
            return 'Date et heure invalides.';
        }
        if ($date->format('Y') < '2000' || $date->format('Y') > '2100') {
            return 'La date doit être comprise entre 2000 et 2100.';
        }
        if ($mustBeFuture && $date <= new \DateTimeImmutable('now')) {
            return 'La date de l\'événement doit être dans le futur.';
        }
        return null;
    }

    public static function toSqlDateTime(string $value): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        return $date->format('Y-m-d H:i:s');
    }

    public static function toInputDateTime(?string $sqlValue): string
    {
        if ($sqlValue === null || $sqlValue === '') {
            return '';
        }
        try {
            return (new \DateTimeImmutable($sqlValue))->format('Y-m-d\TH:i');
        } catch (\Exception $e) {
            return '';
        }
    }

    public static function amount(string $value, bool $required = true): ?string
    {
        if ($value === '') {
            return $required ? 'Le montant est obligatoire.' : null;
        }
        if (!preg_match('/^[0-9]{1,7}([.,][0-9]{1,2})?$/', $value)) {
            return 'Montant invalide (ex. 50 ou 50,5 ou 50.00).';
        }
        $number = (float) str_replace(',', '.', $value);
        if ($number < self::MIN_AMOUNT) {
            return 'Le montant minimum est de ' . self::MIN_AMOUNT . ' TND.';
        }
        if ($number > self::MAX_AMOUNT) {
            return 'Le montant maximum est de ' . number_format(self::MAX_AMOUNT, 0, ',', ' ') . ' TND.';
        }
        return null;
    }

    public static function normalizeAmount(string $value): string
    {
        return number_format((float) str_replace(',', '.', $value), 2, '.', '');
    }

    public static function capacity(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^[0-9]{1,6}$/', $value) || (int) $value < 1 || (int) $value > 100000) {
            return 'Nombre de places : entier entre 1 et 100 000 (laisser vide si illimité).';
        }
        return null;
    }

    public static function message(string $value): ?string
    {
        return mb_strlen($value) > 500 ? 'Le message ne doit pas dépasser 500 caractères.' : null;
    }

    public static function sponsorName(string $value): ?string
    {
        $length = mb_strlen($value);
        if ($length < 2 || $length > 150) {
            return 'Nom du sponsor : entre 2 et 150 caractères.';
        }
        return null;
    }

    public static function sponsorDescription(string $value): ?string
    {
        return mb_strlen($value) > 500 ? 'La description ne doit pas dépasser 500 caractères.' : null;
    }

    public static function website(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        if (mb_strlen($value) > 255 || !preg_match('#^https?://#i', $value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return 'Site web invalide (doit commencer par http:// ou https://).';
        }
        return null;
    }

    public static function optionalEmail(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        return Validator::email($value);
    }
}
