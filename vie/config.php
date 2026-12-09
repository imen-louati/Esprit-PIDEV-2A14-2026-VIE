<?php
$config = [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'basaP',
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
    'payment' => [
        // stripe (défaut) | konnect | simulation | off
        'provider' => 'stripe',
        // true = sans clé Stripe, on utilise la passerelle simulée (développement). Mettre false en production.
        'simulation_fallback' => true,
        'currency' => 'TND',
        'stripe' => [
            'secret_key' => getenv('STRIPE_SECRET_KEY') ?: '',
            // Stripe ne gère pas le TND : conversion dans cette devise (taux à ajuster).
            'currency' => 'eur',
            'tnd_per_unit' => 3.4,
            'locale' => 'fr',
        ],
        'lifespan_minutes' => 30,
        'konnect' => [
            'api_key' => getenv('KONNECT_API_KEY') ?: '',
            'wallet_id' => getenv('KONNECT_WALLET_ID') ?: '',
            'base_url' => getenv('KONNECT_BASE_URL') ?: 'https://api.sandbox.konnect.network/api/v2',
            'accepted_methods' => ['wallet', 'bank_card', 'e-DINAR'],
            'add_fees_to_amount' => false,
            'theme' => 'light',
        ],
    ],
];

// Réglages locaux (clés secrètes) : fichier jamais publié sur GitHub.
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
