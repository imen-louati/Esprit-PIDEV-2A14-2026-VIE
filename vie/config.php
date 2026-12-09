<?php
$config = [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'projetv',
        'user' => 'root',
        'pass' => '',
    ],
    'session_lifetime' => 1800,
    'login_max_attempts' => 5,
    'login_lock_seconds' => 900,
    'reset_lifetime_minutes' => 30,
    'reset_max_requests' => 3,
    'mail_mode' => 'log',
    'mail_from' => 'no-reply@vie.tn',
    'app_url' => '',
    'pusher' => ['app_id' => '', 'key' => '', 'secret' => '', 'cluster' => 'eu'],
    'google' => ['client_id' => '', 'client_secret' => '', 'redirect_uri' => ''],
];

// Réglages locaux (clés secrètes) : fichier jamais publié sur GitHub.
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
