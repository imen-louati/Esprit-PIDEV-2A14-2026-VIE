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
    // Messagerie temps réel (facultatif) : pusher.com > Channels > App Keys
    'pusher' => ['app_id' => '', 'key' => '', 'secret' => '', 'cluster' => 'eu'],
    // Google Agenda : redirect_uri = http://localhost/vie/index.php?page=google-callback
    'google' => ['client_id' => '', 'client_secret' => ''],
    // Assistant IA : clé gratuite sur https://openrouter.ai/settings/keys (sk-or-v1-...)
    'chatbot' => ['api_key' => 'sk-or-v1-COLLER_LA_CLE_ICI'],
    // Module 6 : métiers IA (tout est facultatif, voir docs/README-module6-ia.md)
    'ia' => [
        'translation' => [
            'provider' => 'auto',            // auto | deepl | google
            'deepl_key' => '',               // clé DeepL API (Free ou Pro)
            // 'deepl_url' => 'https://api.deepl.com/v2/translate', // compte Pro
            'google_key' => '',              // clé Google Cloud (API Cloud Translation activée)
        ],
        'blog_summary' => [
            'gemini_key' => '',              // clé gratuite : https://aistudio.google.com (Get API key)
            // 'anthropic_key' => '',        // facultatif : clé API Claude
            // 'min_chars' => 100,           // pour tester avec un blog court
        ],
        'distress' => [
            // Utilise les clés de « blog_summary » ci-dessus. Les commentaires parlent de santé : vérifiez les conditions
            // de votre offre d'API avant de l'utiliser avec de vraies personnes, ou mettez 'api_enabled' => false.
            // 'python_bin' => 'C:\\Python312\\python.exe', // si Python n'est pas trouvé automatiquement
        ],
        'tts' => [
            'google_key' => '',              // clé Google Cloud (API Text-to-Speech activée)
        ],
    ],
];
