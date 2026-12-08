# Module 4 — Événement, Sponsor & Don (base `modulos`)

Ce dossier contient **uniquement** le module 4. Il se copie par-dessus la plateforme VIE (le dossier `vie/` de ce zip a la même arborescence que le projet).

## 1. Base de données

Dans phpMyAdmin (onglet SQL), sur la base **`modulos`** (créée par `database/database.sql` de la plateforme) :

| Situation | Fichier à importer |
|---|---|
| Installation neuve du module | `module4_evenement_sponsor_don.sql` puis `module4_paiement.sql` |
| Module 4 déjà installé avant l'ajout des inscriptions | `module4_inscriptions.sql` seulement |

`config.php` de la plateforme doit avoir `'name' => 'modulos'`.

## 2. Fichiers à copier

Tout le contenu de `vie/` (controllers, modèle, validateur, passerelles de paiement, vues, SQL, `config.local.example.php`).

## 3. Fichiers partagés à modifier à la main (dossier `vie/snippets/`)

1. `routes.php` : ajouter les `use` et les routes de `routes.module4.php.txt`.
2. `app/helpers.php` : ajouter à la fin le contenu de `helpers.module4.php.txt` (formatMoney, eventTypeLabel, seatsLeft, goalPercent…).
3. `assets/css/dashboard.css` : ajouter `dashboard.css.txt` (les classes `evt-*`, `filters`, `progress`… existent déjà dans le CSS de la plateforme).
4. `app/Views/partials/sidebar.php` : liens `events`, `sponsors`, `donations` (admin) et `community` (patient, proche, médecin).

5. `config.php` : remplacer le bloc `'payment' => [...]` par celui de `config.payment.php.txt` (fichier `config.php` complet de la plateforme, à titre de référence), avec `'name' => 'modulos'` pour la base.

## 4. Paiement Stripe

`app/Core/Payment/StripeGateway.php` + `PaymentService.php` : Checkout hébergé par Stripe (cURL, sans SDK). Copiez `config.local.example.php` en `config.local.php` et collez votre clé secrète de test `sk_test_…` (compte Stripe avec e-mail suffisant en mode test). Sans clé, la passerelle simulée s'active automatiquement (`simulation_fallback`). Stripe ne gère pas le TND : conversion en EUR via `tnd_per_unit`.

## 6. Nouveautés de cette version

- Base renommée **`modulos`**.
- Paiement **Stripe** (carte de test `4242 4242 4242 4242`).
- **Places limitées** (`evenements.capacite`) et **inscriptions** (table `inscriptions`) : inscription / annulation, blocage quand c'est complet (transaction + `FOR UPDATE`).
- Fiche détaillée d'un événement côté utilisateur (`event-view`), « Mes inscriptions », recherche et filtre par type.
- Export **.ics** pour l'agenda (`event-ics`).
- Admin : liste des inscrits, jauge de places, retrait d'une inscription, export CSV (`events-participants-export`).
