<?php

namespace App\Core;

use RuntimeException;

/**
 * Erreur d'un service externe (clé absente, quota, réseau, réponse invalide).
 * Le message est destiné à l'utilisateur ; le détail technique est écrit dans le journal PHP.
 */
class ApiException extends RuntimeException
{
    public const NOT_CONFIGURED = 1;
    public const UNAVAILABLE = 2;

    public static function notConfigured(string $service): self
    {
        return new self($service . ' n\'est pas disponible : la clé d\'API n\'est pas configurée sur ce serveur.', self::NOT_CONFIGURED);
    }

    public static function unavailable(string $service, string $detail = ''): self
    {
        if ($detail !== '') {
            error_log('[VIE] ' . $service . ' : ' . $detail);
        }
        return new self($service . ' est momentanément indisponible. Réessayez plus tard.', self::UNAVAILABLE);
    }
}
