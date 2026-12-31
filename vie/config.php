<?php
$config = [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'BaseDeVie',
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
    // Messagerie temps réel (Pusher) : clés dans config.local.php, sinon actualisation toutes les 4 s
    'pusher' => ['app_id' => '', 'key' => '', 'secret' => '', 'cluster' => 'eu'],
    // Google Agenda (OAuth) : identifiants dans config.local.php
    'google' => ['client_id' => '', 'client_secret' => '', 'redirect_uri' => ''],
    // Assistant IA (chatbot) : OpenRouter, modèles gratuits. La clé va dans config.local.php (jamais dans Git)
    // ou dans la variable d'environnement OPENROUTER_API_KEY. Sans clé : mode hors-ligne (réponses issues de la base de connaissances).
    'chatbot' => [
        'enabled' => true,
        'api_key' => getenv('OPENROUTER_API_KEY') ?: '',
        'endpoint' => 'https://openrouter.ai/api/v1/chat/completions',
        // openrouter/free = routeur qui choisit un modèle gratuit disponible. Remplaçable par un modèle précis « …:free ».
        'model' => 'openrouter/free',
        'attempts' => 2,
        'timeout' => 30,
        'max_tokens' => 700,
        'temperature' => 0.3,
        'rate_limit_max' => 20,
        'rate_limit_window' => 600,
        'site_url' => 'http://localhost/vie/',
        'site_title' => 'VIE Cancer Care',
    ],
    // Module 6 : métiers « IA / API externes » (similarité, traduction, lecture vocale).
    // Les clés ne doivent JAMAIS être commitées : utilisez des variables d'environnement
    // ou le fichier config.local.php (ignoré par Git, voir config.local.example.php).
    'ia' => [
        // Publications similaires : calcul local (aucune API), seuils en pourcentage
        'similarity_min' => 30,        // en dessous : pas affichée
        'similarity_close' => 60,      // « Très proche »
        'similarity_duplicate' => 85,  // « Doublon probable »
        'similarity_candidates' => 300, // nombre de blogs publiés comparés (les plus récents)

        // Résumé des discussions : calcul local (aucune API)
        'summary_min_comments' => 3,   // nombre minimal de commentaires pour afficher un résumé
        'summary_points' => 3,         // nombre de points clés extraits

        // Traduction : 'auto' (DeepL puis Google), 'deepl' ou 'google'
        'translation' => [
            'provider' => 'auto',
            'deepl_key' => getenv('DEEPL_API_KEY') ?: '',
            'deepl_url' => 'https://api-free.deepl.com/v2/translate', // api.deepl.com pour un compte Pro
            'google_key' => getenv('GOOGLE_API_KEY') ?: '',
            'google_url' => 'https://translation.googleapis.com/language/translate/v2',
            'timeout' => 15,
        ],

        // Résumé d'un blog long par IA (Gemini ou Claude) ; sans clé : résumé par extraction, sans IA
        'blog_summary' => [
            'provider' => 'auto',          // auto | gemini | claude
            'min_chars' => 300,            // longueur minimale d'un blog pour proposer le résumé
            'points' => 3,                 // nombre de points clés demandés
            'gemini_key' => getenv('GEMINI_API_KEY') ?: '',   // clé gratuite : Google AI Studio
            // Modèles essayés dans l'ordre (le suivant est utilisé si le premier est introuvable)
            'gemini_models' => ['gemini-flash-latest', 'gemini-2.5-flash'],
            'gemini_url' => 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            'anthropic_key' => getenv('ANTHROPIC_API_KEY') ?: '',
            'anthropic_model' => 'claude-haiku-5-5',
            'anthropic_url' => 'https://api.anthropic.com/v1/messages',
            'timeout' => 30,
        ],

        // Détection des commentaires nécessitant un soutien : API d'analyse (clés de « blog_summary ») + algorithme Python local.
        // Les poids et les seuils du score se règlent dans python/detresse/lexique.py.
        'distress' => [
            'api_enabled' => true,         // false : aucun commentaire n'est envoyé à une API, le lexique Python travaille seul
            'timeout' => 8,                // secondes d'attente de l'API pendant la publication d'un commentaire
            'python_bin' => getenv('PYTHON_BIN') ?: '',  // vide : recherche automatique (python3, python, py)
            'python_timeout' => 10,
            'recurrence_days' => 7,        // plusieurs signalements du même auteur sur cette période augmentent la priorité
            'notify_levels' => ['urgent', 'eleve'],      // niveaux qui envoient un e-mail à l'équipe
            // Message montré à l'auteur seul, après un commentaire de priorité élevée ou urgente
            'support_message' => 'Ce que vous traversez semble difficile, et vous n\'avez pas à le porter seul(e). Parlez-en à un proche ou à votre équipe soignante. Un membre de l\'équipe VIE lira votre message, mais ce site n\'est pas surveillé en continu. Si vous êtes en danger ou pensez à vous faire du mal, appelez tout de suite le 190 (SAMU, Tunisie) ou le numéro d\'urgence de votre pays.',
        ],

        // Lecture vocale : Google Cloud Text-to-Speech (sans clé : voix du navigateur en secours)
        'tts' => [
            'google_key' => getenv('GOOGLE_TTS_API_KEY') ?: (getenv('GOOGLE_API_KEY') ?: ''),
            'url' => 'https://texttospeech.googleapis.com/v1/text:synthesize',
            'timeout' => 30,
        ],
    ],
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

if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace_recursive($config, require __DIR__ . '/config.local.php');
}

return $config;
