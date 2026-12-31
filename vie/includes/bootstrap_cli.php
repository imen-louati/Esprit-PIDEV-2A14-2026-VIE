<?php
// Chargement minimal (autoload + encodage) pour les scripts en ligne de commande : pas de session, pas d'en-têtes HTTP.
declare(strict_types=1);

mb_internal_encoding('UTF-8');
spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = __DIR__ . '/../app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
