# Module 4 : Événement, Sponsor, Don, Paiement (+ analyse des dons et reçu PDF)

Contenu : uniquement les fichiers du module 4, aux mêmes chemins que le projet VIE.
Base de données : **BaseDeVie**.

## 1. Copier les fichiers
Copier le dossier `module4/` par-dessus le projet (app/, database/). Aucune bibliothèque à installer.

## 2. Base de données (phpMyAdmin, base BaseDeVie)
Installation neuve : `database/database.sql` du projet complet contient déjà tout.
Sinon, importer dans l'ordre : `module4_evenement_sponsor_don.sql`, `module4_inscriptions.sql`, `module4_paiement.sql`, puis (facultatif) `module4_donnees_exemple.sql`.

## 3. Fichiers partagés à compléter (non inclus car communs à tous les modules)

### routes.php : ajouter les `use` des contrôleurs (EventsController, SponsorsController, DonationsController, PaymentController, PaymentWebhookController, CommunityController) et ce bloc
```php
    // Module 4 : Événements, Sponsors, Dons & Paiement
    'events' => [EventsController::class, 'index'],
    'events-show' => [EventsController::class, 'show'],
    'events-create' => [EventsController::class, 'create'],
    'events-edit' => [EventsController::class, 'edit'],
    'events-delete' => [EventsController::class, 'delete'],
    'events-status' => [EventsController::class, 'setStatus'],
    'events-participants-export' => [EventsController::class, 'participantsExport'],
    'events-participant-remove' => [EventsController::class, 'removeParticipant'],

    'sponsors' => [SponsorsController::class, 'index'],
    'sponsors-create' => [SponsorsController::class, 'create'],
    'sponsors-edit' => [SponsorsController::class, 'edit'],
    'sponsors-delete' => [SponsorsController::class, 'delete'],
    'sponsors-status' => [SponsorsController::class, 'setStatus'],

    'donations' => [DonationsController::class, 'index'],
    'donations-create' => [DonationsController::class, 'create'],
    'donations-delete' => [DonationsController::class, 'delete'],
    'donations-status' => [DonationsController::class, 'setStatus'],
    'donations-sync' => [DonationsController::class, 'sync'],
    'donations-export' => [DonationsController::class, 'export'],
    'donations-receipt-pdf' => [DonationsController::class, 'receiptPdf'],
    'donations-analytics' => [DonationsController::class, 'analytics'],

    'community' => [CommunityController::class, 'index'],
    'event-view' => [CommunityController::class, 'show'],
    'event-register' => [CommunityController::class, 'register'],
    'event-unregister' => [CommunityController::class, 'unregister'],
    'event-ics' => [CommunityController::class, 'ics'],
    'event-propose' => [CommunityController::class, 'propose'],
    'event-withdraw' => [CommunityController::class, 'withdraw'],
    'donate' => [CommunityController::class, 'donate'],
    'donate-checkout' => [PaymentController::class, 'checkout'],
    'donate-pay' => [PaymentController::class, 'pay'],
    'payment-return' => [PaymentController::class, 'back'],
    'payment-simulate' => [PaymentController::class, 'simulate'],
    'donation-receipt' => [PaymentController::class, 'receipt'],
    'donation-receipt-pdf' => [PaymentController::class, 'receiptPdf'],
    'payment-webhook' => [PaymentWebhookController::class, 'handle'],
```

### app/Views/partials/sidebar.php (menu admin)
Ajouter après « Dons » : `['donations-analytics', 'Analyse des dons', 'i-pulse'],`

### app/helpers.php : ajouter à la fin
```php
/** N° de reçu : REC-AAAA-000123 (année de création du don). */
function donationReceiptNumber(array $don): string
{
    return 'REC-' . date('Y', strtotime((string) $don['created_at'])) . '-' . str_pad((string) $don['id'], 6, '0', STR_PAD_LEFT);
}

/** Code d'authenticité du reçu (HMAC) : permet de vérifier qu'un PDF n'a pas été falsifié. */
function donationReceiptCode(array $don): string
{
    $config = require __DIR__ . '/../config.php';
    $secret = (string) ($config['receipt_secret'] ?? '');
    if ($secret === '') {
        $secret = hash('sha256', 'vie-receipt|' . ($config['db']['name'] ?? '') . '|' . ($config['db']['pass'] ?? ''));
    }
    $payload = donationReceiptNumber($don) . '|' . number_format((float) $don['montant'], 3, '.', '') . '|' . ($don['confirmed_at'] ?? '');
    return 'VIE-' . strtoupper(substr(hash_hmac('sha256', $payload, $secret), 0, 10));
}

/** Nombre entier (0 à 999 999 999) en lettres, français. */
function frenchNumberWords(int $n): string
{
    if ($n === 0) {
        return 'zéro';
    }
    $units = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize'];
    $tens = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    $below100 = function (int $x, bool $final) use ($units, $tens): string {
        if ($x < 17) {
            return $units[$x];
        }
        if ($x < 20) {
            return 'dix-' . $units[$x - 10];
        }
        $t = intdiv($x, 10);
        $u = $x % 10;
        if ($t === 7 || $t === 9) {
            $base = $t === 7 ? 'soixante' : 'quatre-vingt';
            $rest = 10 + $u;
            if ($t === 7) {
                return $base . ($rest === 11 ? ' et onze' : '-' . ($rest < 17 ? $units[$rest] : 'dix-' . $units[$rest - 10]));
            }
            return $base . '-' . ($rest < 17 ? $units[$rest] : 'dix-' . $units[$rest - 10]);
        }
        if ($t === 8) {
            return $u === 0 ? ($final ? 'quatre-vingts' : 'quatre-vingt') : 'quatre-vingt-' . $units[$u];
        }
        $w = $tens[$t];
        if ($u === 0) {
            return $w;
        }
        return $w . ($u === 1 ? ' et un' : '-' . $units[$u]);
    };

    $below1000 = function (int $x, bool $final) use ($below100, $units): string {
        $h = intdiv($x, 100);
        $r = $x % 100;
        $out = '';
        if ($h > 0) {
            $out = ($h === 1 ? 'cent' : $units[$h] . ' cent') . ($h > 1 && $r === 0 && $final ? 's' : '');
        }
        if ($r > 0) {
            $out .= ($out !== '' ? ' ' : '') . $below100($r, $final);
        }
        return $out;
    };

    $parts = [];
    $millions = intdiv($n, 1000000);
    $thousands = intdiv($n % 1000000, 1000);
    $rest = $n % 1000;
    if ($millions > 0) {
        $parts[] = $below1000($millions, false) . ' million' . ($millions > 1 ? 's' : '');
    }
    if ($thousands > 0) {
        $parts[] = ($thousands === 1 ? '' : $below1000($thousands, false) . ' ') . 'mille';
    }
    if ($rest > 0) {
        $parts[] = $below1000($rest, true);
    }
    return trim(implode(' ', $parts));
}

/** Montant en lettres : « cent vingt dinars et cinq cents millimes ». */
function amountInWords($amount): string
{
    $millimes = (int) round(((float) $amount) * 1000);
    $dinars = intdiv($millimes, 1000);
    $rest = $millimes % 1000;
    $out = frenchNumberWords($dinars) . ' dinar' . ($dinars > 1 ? 's' : '');
    if ($rest > 0) {
        $out .= ' et ' . frenchNumberWords($rest) . ' millime' . ($rest > 1 ? 's' : '');
    }
    return $out;
}
```

### assets/css/dashboard.css : ajouter à la fin
```css
/* ---- Analyse des dons (graphiques SVG serveur) ---- */
.chart-wrap { width: 100%; overflow-x: auto; }
.chart-svg { width: 100%; height: auto; display: block; min-width: 520px; }
.chart-narrow .chart-svg { min-width: 0; max-width: 420px; }
.chart-note { font-size: 12.5px; margin-top: 10px; }
.legend { display: flex; flex-wrap: wrap; gap: 8px 22px; margin-top: 12px; font-size: 13px; color: var(--muted); }
.legend span { display: inline-flex; align-items: center; gap: 8px; }
.legend i, .legend-list i { width: 12px; height: 12px; border-radius: 4px; display: inline-block; flex: none; }
.legend-dash { border: 2px dashed var(--pink); background: var(--soft-pink); }
.donut-row { display: flex; align-items: center; gap: 26px; flex-wrap: wrap; }
.donut-svg { width: 190px; height: 190px; flex: none; }
.legend-list { display: grid; gap: 12px; flex: 1; min-width: 200px; }
.legend-list li { display: flex; align-items: center; gap: 10px; font-size: 13px; }
.legend-list li span { flex: 1; display: grid; }
.legend-list li small { color: var(--muted); font-size: 12px; }
.insights { display: grid; gap: 10px; }
.insight { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border-radius: 14px; background: var(--bg); font-size: 13.5px; }
.insight b { flex: none; width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; font-size: 12px; color: #fff; background: var(--blue); }
.insight-good { background: var(--soft-green); }
.insight-good b { background: var(--green); }
.insight-warn { background: var(--soft-amber); }
.insight-warn b { background: var(--amber); }
.goal-list { display: grid; gap: 18px; }
.goal-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 8px; flex-wrap: wrap; }
.goal-meta { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 8px; font-size: 12.5px; }
@media print {
    .chart-svg { min-width: 0; }
}
```

### config.php : bloc paiement
```php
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
```
Facultatif : `'receipt_secret' => '...'` dans `config.local.php` (clé du code d'authenticité des reçus).

## 4. Nouveautés de cette version
- **Analyse des dons** (admin, route `donations-analytics`) : KPI, tendance mensuelle, moyenne mobile, prévision (régression linéaire), objectifs par événement avec projection, segmentation, meilleurs donateurs, dons atypiques (z-score), recommandations automatiques, graphiques SVG.
- **Reçu PDF** : généré après paiement (`donation-receipt-pdf` donateur, `donations-receipt-pdf` admin), avec montant en lettres et code d'authenticité ; e-mail de confirmation envoyé par `PaymentService`.

## 5. Description fonctionnelle du module (extrait du README)

## Module 4 : Événement, Sponsor, Don & Paiement

Base de données : **`BaseDeVie`** (une seule base pour tout le site). Tables : `evenements` (avec `capacite`), `sponsors`, `dons`, `inscriptions` (+ `centres` minimale). Installation neuve : `database/database.sql` contient déjà ces tables. Base `BaseDeVie` existante : importer seulement `database/module4_evenement_sponsor_don.sql`. Module 4 installé avant l'ajout des inscriptions : `database/module4_inscriptions.sql`. Table `paiements` seule : `database/module4_paiement.sql`.

| Rôle | Pages |
|---|---|
| Admin | `events`, `events-show`, `events-create`, `events-edit`, `events-delete`, `events-status` · `sponsors`, `sponsors-create`, `sponsors-edit`, `sponsors-delete`, `sponsors-status` · `donations`, `donations-create`, `donations-status`, `donations-delete` |
| Admin (inscriptions) | `events-participants-export` (CSV des inscrits), `events-participant-remove` ; liste des inscrits et jauge de places dans `events-show` ; champ « Nombre de places » dans `events-create` / `events-edit` |
| Patient, proche, médecin | `community` (événements avec recherche + filtre par type, sponsors, mes inscriptions, mes propositions, mes dons), `event-view` (fiche détaillée), `event-register`, `event-unregister`, `event-ics` (ajout à l'agenda), `event-propose`, `event-withdraw`, `donate` |
| Public | Section « Événements » et « Nos partenaires » de `home.php` (événements publiés à venir) |

Règles :

- Un événement créé par l'admin est publié tout de suite. Un événement proposé par un utilisateur est `pending` jusqu'à validation (3 propositions en attente maximum par utilisateur).
- Seuls les événements `published` et à venir sont visibles et acceptent des dons.
- Un don déclaré par un utilisateur est `pending` (5 maximum en attente). Seuls les dons `confirmed` comptent dans les totaux et la jauge d'objectif.
- Le donateur choisit « Payer maintenant en ligne » ou « Payer plus tard ». Un paiement réussi confirme le don automatiquement et débloque un reçu imprimable.
- Un sponsor n'a pas de compte : l'admin enregistre ses dons (`donations-create`). Un sponsor actif apparaît sur l'accueil et dans les espaces ; il est rattaché à un événement par ses dons confirmés.
- **Inscriptions** : un utilisateur connecté s'inscrit à un événement `published` et à venir, une seule fois. Si `capacite` est renseignée, l'inscription est refusée quand l'événement est complet (vérification dans une transaction avec verrou `FOR UPDATE` : pas de dépassement en cas de clics simultanés). Les inscrits ne sont visibles que de l'admin ; les autres utilisateurs voient seulement le nombre de places restantes. Supprimer un événement ou un compte supprime ses inscriptions (`ON DELETE CASCADE`).
- Le fichier `.ics` d'un événement publié s'importe dans Google Agenda, Outlook ou Apple Calendar.
- L'identité des donateurs n'est jamais affichée aux autres utilisateurs (seulement les totaux et les sponsors).
- Supprimer un événement ou un sponsor conserve ses dons (`ON DELETE SET NULL`).

#### Paiement en ligne (Stripe, avec Konnect et simulation en option)

Pages : `donate-checkout`, `donate-pay`, `payment-return`, `payment-webhook`, `payment-simulate`, `donation-receipt` (utilisateurs) · `donations-sync`, `donations-export` (admin). Table : `paiements` (déjà dans `database.sql` ; `database/module4_paiement.sql` pour une base existante).

Fonctionnement avec **Stripe Checkout** : VIE crée une session (`POST /v1/checkout/sessions`), redirige le donateur vers la page de paiement hébergée par Stripe, puis **revérifie toujours** le statut par `GET /v1/checkout/sessions/{id}` avant de confirmer un don. Le webhook ne sert que de déclencheur, jamais de preuve. Les données de carte ne passent jamais par VIE. Au retour du navigateur la même vérification est lancée, donc le paiement fonctionne aussi en local sans webhook.

**Devise** : Stripe ne gère pas le dinar tunisien. Le don en TND est converti en euros avec `payment.stripe.tnd_per_unit` (nombre de TND pour 1 EUR, à ajuster). Minimum Stripe : 0,50 EUR.

Configuration (ne jamais committer les clés) :

1. Créer un compte Stripe (e-mail suffisant pour le **mode test**, ni compte bancaire ni pièce d'identité), puis copier la **clé secrète** de test `sk_test_…` (Développeurs → Clés API).
2. Copier `config.local.example.php` en `config.local.php` (ignoré par Git) et y coller la clé. Elle peut aussi venir de la variable d'environnement `STRIPE_SECRET_KEY`.
3. Payer avec la carte de test `4242 4242 4242 4242`, n'importe quelle date future et n'importe quel CVC. Carte refusée : `4000 0000 0000 0002`.
4. Extension PHP `curl` activée (c'est le cas par défaut sous XAMPP).

Webhook (facultatif, en ligne seulement) : dans Stripe, ajouter l'endpoint `https://votre-domaine/vie/index.php?page=payment-webhook` pour l'événement `checkout.session.completed`.

Modes (`payment.provider`) : `stripe` (défaut), `konnect`, `simulation` (page de paiement de démonstration, sans compte ni clé), `off` (dons confirmés à la main). Tant que `simulation_fallback` vaut `true` et qu'aucune clé Stripe n'est renseignée, la simulation est utilisée automatiquement : **mettre `simulation_fallback` à `false` en production**. Un don payé en ligne ne peut pas être supprimé, seulement refusé.



### Notes d'intégration (module 4)

- La politique CSP (`app/Core/Security.php`) autorise `https://checkout.stripe.com` dans `form-action`, nécessaire à la redirection vers la page de paiement hébergée par Stripe ; l'ajout de `https://tile.openstreetmap.org` pour la carte est conservé.
- `config.php` charge un `config.local.php` facultatif (secrets, non versionné). `config.local.example.php` sert de modèle ; ne jamais committer de clé.
- Dashboard admin et espaces patient / proche / médecin : les blocs « financement » restent masqués ou vides si les tables du module 4 ne sont pas importées (aucune erreur affichée).

