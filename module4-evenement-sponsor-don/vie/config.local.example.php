<?php
// Copier ce fichier en config.local.php (ignoré par Git).
// Clé secrète Stripe MODE TEST : dashboard.stripe.com/test/apikeys (« Clé secrète », sk_test_...).
return [
    // URL de VIE vue par le navigateur, avec le / final. Local : http://localhost/vie/
    'app_url' => 'http://localhost/vie/',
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
