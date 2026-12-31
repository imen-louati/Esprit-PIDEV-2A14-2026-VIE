<?php
// Copier ce fichier en config.local.php (ignoré par Git).
// Clé secrète Stripe MODE TEST : dashboard.stripe.com/test/apikeys (« Clé secrète », sk_test_...).
return [
    // URL de VIE vue par le navigateur, avec le / final. Local : http://localhost/vie/
    'app_url' => 'http://localhost/vie/',
    // Messagerie temps réel (Pusher) : pusher.com > App Keys
    'pusher' => [
        'app_id'  => 'COLLER_APP_ID',
        'key'     => 'COLLER_CLE_PUBLIQUE',
        'secret'  => 'COLLER_CLE_SECRETE',
        'cluster' => 'eu',
    ],
    // Google Agenda (OAuth) : console.cloud.google.com > Identifiants
    'google' => [
        'client_id'     => 'COLLER_CLIENT_ID.apps.googleusercontent.com',
        'client_secret' => 'COLLER_CLIENT_SECRET',
        'redirect_uri'  => 'http://localhost/vie/index.php?page=google-callback',
    ],
    'payment' => [
        'provider' => 'stripe',
        'simulation_fallback' => false,
        'stripe' => [
            'secret_key' => 'sk_test_COLLER_LA_CLE_SECRETE_ICI',
            'currency' => 'eur',
            'tnd_per_unit' => 3.4,
        ],
    ],
];
