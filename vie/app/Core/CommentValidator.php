<?php

namespace App\Core;

/**
 * Validation serveur d'un commentaire (le même contrôle existe côté navigateur via minlength / maxlength).
 */
final class CommentValidator
{
    public const MIN = 2;
    public const MAX = 1000;

    /** Retourne un message d'erreur, ou null si le commentaire est valide. */
    public static function contenu(string $value): ?string
    {
        $length = mb_strlen($value);
        if ($value === '') {
            return 'Le commentaire est vide.';
        }
        if ($length < self::MIN || $length > self::MAX) {
            return 'Le commentaire doit contenir entre ' . self::MIN . ' et ' . self::MAX . ' caractères.';
        }
        if (!preg_match('/[\p{L}\p{N}]/u', $value)) {
            return 'Le commentaire doit contenir au moins une lettre ou un chiffre.';
        }
        return null;
    }
}
