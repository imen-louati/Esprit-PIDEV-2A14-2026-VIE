<?php

namespace App\Core;

/**
 * Validation serveur du formulaire de blog.
 * Les mêmes règles existent côté navigateur (attributs minlength / maxlength / pattern
 * lus par assets/js/forms.js). Seul le PHP fait foi : le JavaScript peut être contourné.
 */
final class BlogValidator
{
    public const TITRE_MIN = 5;
    public const TITRE_MAX = 200;
    public const CONTENU_MIN = 20;
    public const CONTENU_MAX = 5000;

    public static function titre(string $value): ?string
    {
        $length = mb_strlen($value);
        if ($value === '') {
            return 'Le titre est obligatoire.';
        }
        if ($length < self::TITRE_MIN || $length > self::TITRE_MAX) {
            return 'Le titre doit contenir entre ' . self::TITRE_MIN . ' et ' . self::TITRE_MAX . ' caractères.';
        }
        if (!preg_match('/\p{L}/u', $value)) {
            return 'Le titre doit contenir au moins une lettre.';
        }
        return null;
    }

    public static function contenu(string $value): ?string
    {
        $length = mb_strlen($value);
        if ($value === '') {
            return 'Le contenu est obligatoire.';
        }
        if ($length < self::CONTENU_MIN || $length > self::CONTENU_MAX) {
            return 'Le contenu doit contenir entre ' . self::CONTENU_MIN . ' et ' . self::CONTENU_MAX . ' caractères.';
        }
        return null;
    }

    /** @return array<string,string> erreurs indexées par champ (vide = formulaire valide) */
    public static function validate(array $form): array
    {
        $errors = [];
        if (($m = self::titre((string) ($form['titre'] ?? ''))) !== null) {
            $errors['titre'] = $m;
        }
        if (($m = self::contenu((string) ($form['contenu'] ?? ''))) !== null) {
            $errors['contenu'] = $m;
        }
        return $errors;
    }
}
