<?php
// Copiez ce fichier en config.local.php (ignoré par Git) et renseignez vos clés.
// Il est fusionné avec config.php : ne mettez que ce qui change.
return [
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
