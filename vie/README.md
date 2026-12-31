# VIE — Plateforme de santé et bien-être inclusif

Projet universitaire ESPRIT (Technologies Web 2A, 2026-2027) — groupe **ALTHEA**.
VIE accompagne les patients atteints de cancer, leurs proches et les médecins : information, suivi et coordination.

## Version intégrée (6 modules réunis)

Base commune : `BaseDeVie`. Y sont réunis :

| Origine | Ce qui est intégré | Documentation d'origine |
|---|---|---|
| vie-BaseDeVie | socle : utilisateurs, RDV, messagerie, blog, événements, dons, analyse des dons, reçus PDF, chatbot | ce fichier |
| vie-integre-basaP | historique évolutif et comparaison des diagnostics, analyses jointes | `docs/README-diagnostics-basaP.md` |
| vie-plateforme-integree | carte : « Meilleur choix » (prix / distance / stock) | `docs/README-points-de-vente.md` |
| vie_plateforme_module6_ia | traduction, lecture vocale, résumés, similarité, signalements | `docs/README-module6-ia.md` |
| chaima | module 3 : articles et catégories, recherche, recommandations | `docs/README-module3-articles.md` |
| mariem | module 5 : centres, équipements, réservations, avis, recommandations | tables `centre`, `equipement`, `reservation`, `avis` (`database/module5.sql`) |

- **Installation neuve** : importer uniquement `database/database.sql` (contient aussi les données de démonstration : articles et points de vente).
- **Données de démonstration seules** (réexécutables sans doublons) : `database/articles_test.sql` et `database/shop_donnees_test.sql`. Les produits de la boutique sont créés pour chaque patient actif : importer `shop_donnees_test.sql` après la création d'un compte patient.
- **Base `BaseDeVie` déjà installée** : la sauvegarder, puis importer uniquement `database/migration-integration.sql`.
- Les documents d'origine (`docs/`) citent `basaP` ou `projetV` : la base est maintenant `BaseDeVie`.
- Les motifs de refus des blogs sont dans la colonne `raison_refus` (le module IA utilisait `motif_refus`).
- Python 3 est nécessaire pour la détection du besoin de soutien ; les clés d'API sont facultatives.

## Périmètre de cette version

- Intégration des templates **Front-Office** (`includes/` + `require_once`) et **Back-Office** (MVC : `app/Controllers`, `app/Views/pages`, `layout.php`, `partials/`, `$currentPage`).
- **Module Gestion des utilisateurs / métiers** avec la table `users` (plus `password_resets` pour la réinitialisation du mot de passe). Aucune donnée n'est pré-remplie : les comptes sont créés depuis l'application.
- **Module Alimentation / Points de vente / Commandes** (intégré depuis `projet_integre`) : tables `alimentation`, `point_vente`, `alim_point_vente`, `commande`.
- **Module 6 : Blog, Réaction & Commentaire** : tables `blog`, `reaction`, `commentaire` (détails en fin de document).
- **Module 4 : Événement, Sponsor, Don & Paiement en ligne** : tables `centres`, `evenements`, `sponsors`, `dons`, `inscriptions`, `paiements` (détails en fin de document).

## Fonctionnalités

| Domaine | Détail |
|---|---|
| Inscription | Patient, proche, médecin (jamais admin en inscription publique). Champs affichés et **validés côté serveur** selon le rôle. |
| Premier compte | Si la table `users` est vide, le premier compte créé devient **administrateur** (amorçage). Créez-le tout de suite après l'installation. |
| Connexion | E-mail + mot de passe, `password_verify`, statut `active` exigé, `session_regenerate_id`, limitation des tentatives (5 / 15 min). |
| Mot de passe oublié | Jeton aléatoire `random_bytes(32)`, **seul le hash SHA-256 est stocké**, expiration 30 min, usage unique, message neutre. |
| CRUD utilisateurs (admin) | Liste filtrable + pagination, fiche, création, modification, suppression, validation des médecins, blocage / déblocage. |
| Rôles et autorisations | `admin`, `medecin`, `patient`, `proche`. Chaque contrôleur déclare `$allowedRoles` ; le rôle est relu en base à chaque requête. |
| Métiers | Code de partage patient (`CC-XXXX-00`), liaison proche ↔ patient, autorisations par le patient (rendez-vous / médicaments / documents, date de fin, révocation), validation des médecins par l'admin. |
| Profil | Modification des informations, changement de mot de passe, suppression du compte. |
| Garde-fous | Impossible de supprimer / bloquer / rétrograder soi-même ou le dernier admin actif. |

### Module Alimentation / Points de vente / Commandes

| Rôle | Pages | Détail |
|---|---|---|
| Admin | `alimentation`, `points-vente`, `stocks` | CRUD des régimes (rattachés à un patient), des points de vente (adresse, latitude, longitude) et des liaisons produit ↔ point de vente avec **prix** et **stock**. |
| Admin | `commandes` | Toutes les commandes. |
| Patient | `carte` | Carte Leaflet / OpenStreetMap : filtre par produit, prix et stock par point de vente, **point de vente le plus proche** (géolocalisation + formule de Haversine), commande d'une unité. |
| Patient | `commandes` | Ses propres commandes. |

Règles : le stock est décrémenté par une requête atomique (`stock > 0`) dans une transaction, donc jamais négatif même en cas de commandes simultanées ; le patient d'une commande est **toujours celui de la session** ; les commandes conservent leur historique si un produit ou un point de vente est supprimé ; la carte n'affiche que les points de vente ayant latitude et longitude.

### Statuts

`active` (actif) · `inactive` (médecin en attente de validation) · `blocked` (bloqué).

## Sécurité (workshop)

- Requêtes **PDO préparées** partout (`ATTR_EMULATE_PREPARES = false`), aucun placeholder réutilisé.
- Mots de passe : `password_hash` / `password_verify` / `password_needs_rehash`.
- **CSRF** : jeton de session sur tous les formulaires POST (déconnexion incluse).
- Sessions : `use_strict_mode`, cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` en HTTPS), expiration après 30 min d'inactivité, régénération de l'identifiant à la connexion.
- En-têtes : `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Cache-Control: no-store`.
- Sortie échappée avec `e()` (`htmlspecialchars`). Aucun message d'erreur SQL affiché.
- Validation des saisies : PHP (`app/Core/Validator.php`) **et** JavaScript (`assets/js/forms.js`).

## Installation (XAMPP / WAMP)

1. PHP **8.0+**, MySQL / MariaDB.
2. Copier le dossier dans `htdocs` (XAMPP) ou `www` (WAMP) : `http://localhost/vie/`.
3. Ouvrir phpMyAdmin → onglet **SQL** → coller le contenu de `database/database.sql` (crée la base `BaseDeVie` et toutes les tables, sans données).
   - Base `BaseDeVie` **déjà créée** avant l'intégration ? Exécuter seulement les scripts des modules manquants : `database/migration-shop.sql` (Alimentation, 4 tables), `database/module6_blog_reaction.sql` (Blog, 3 tables) et/ou `database/module4_evenement_sponsor_don.sql` (Événements, Sponsors, Dons, Inscriptions, Paiements, 6 tables). Aucun ne touche à `users`.
   - Données de démonstration facultatives du module 4 (centres, sponsors, événements, dons) : importer `database/module4_donnees_exemple.sql` une seule fois, après `database.sql`.
   - Paiement en ligne : copier `config.local.example.php` en `config.local.php` (ignoré par Git) pour renseigner la clé Stripe. Sans clé, la passerelle simulée est utilisée (voir « Module 4 »).
4. Adapter si besoin `config.php` (hôte, utilisateur, mot de passe MySQL).
5. Ouvrir `http://localhost/vie/index.php?page=register` et créer le premier compte (administrateur).
6. Se connecter : `http://localhost/vie/index.php?page=login`.

Sans XAMPP : `php -S localhost:8000` depuis le dossier du projet, puis `http://localhost:8000/home.php`.

### E-mails de réinitialisation

Par défaut (`'mail_mode' => 'log'`), le message est écrit dans `storage/mails.log` (dossier protégé par `.htaccess`) car un poste de développement n'a pas de serveur SMTP. Copiez le lien de ce fichier pour tester. En production, passez à `'mail_mode' => 'mail'`, configurez le serveur d'envoi, définissez `'app_url'` et servez le site en **HTTPS**.

## Scénario de test (validation)

1. Créer le premier compte → il devient admin → se connecter (`Dashboard`).
2. Dans une fenêtre privée : s'inscrire comme **patient** → noter son code de partage.
3. S'inscrire comme **proche** avec ce code → le patient le voit dans « Mes proches autorisés » et peut modifier ou révoquer l'accès.
4. S'inscrire comme **médecin** → connexion refusée (en attente) → l'admin le valide depuis le Dashboard → connexion possible.
5. Admin → `Users` : créer, modifier, bloquer, débloquer, supprimer ; tester les filtres.
6. Tenter d'ouvrir `index.php?page=dashboard` avec un compte patient → **403 Accès refusé**.
7. « Mot de passe oublié ? » → lien dans `storage/mails.log` → nouveau mot de passe.
8. Admin → `Alimentation` : ajouter un régime pour un patient ; `Points de vente` : ajouter un lieu avec latitude/longitude (ex. 36.8065 / 10.1815) ; `Prix et stocks` : lier les deux avec un prix et un stock.
9. Patient → `Points de vente` : choisir le produit, cliquer sur un repère, **Commander** → le stock baisse de 1 ; recommander à stock 0 est refusé ; la commande apparaît dans `Mes commandes` (et dans `Commandes` côté admin).

## Architecture

```
index.php              routeur unique (?page=...)
routes.php             page => [Contrôleur, méthode]
config.php             base de données, sessions, mail
home.php               page publique (Front-Office)
includes/              head, navbar, footer, scripts, bootstrap
app/
  Config/Database.php  connexion PDO (singleton)
  Core/                Security (session, CSRF, en-têtes), Validator, Flash, Mailer
  Models/UserModel.php entité utilisateur
  Models/ShopModel.php données du module alimentation / points de vente / commandes
  Models/              BlogModel, ReactionModel, CommentModel (module 6), FundingModel (module 4)
  Core/Payment/        PaymentService, StripeGateway, KonnectGateway, SimulationGateway (module 4)
  Controllers/         Controller (base), Auth, Dashboard, Users, Profile, Doctor, Patient, Proche, Alimentation, PointVente, Stock, Carte, Commande,
                       Front (base pages publiques), Blog, Reaction, Comment, AdminBlog, AdminReaction, AdminComment,
                       Events, Sponsors, Donations, Community, Payment, PaymentWebhook (module 4)
  Views/
    layout.php         assemble head, sidebar, header, $content, footer, scripts
    partials/          head, sidebar, header, footer, scripts
    pages/             vues Back-Office
    auth/              connexion, inscription, mot de passe oublié, réinitialisation
assets/                css, js, img, vendor/leaflet (bibliothèque cartographique, hébergée en local)
database/database.sql  schéma complet de tous les modules (sans données) ; migration-shop.sql / module6_*.sql = un module seul
storage/               journal des e-mails (développement)
```

### Pages (`index.php?page=...`)

`home`, `login`, `register`, `forgot-password`, `reset-password`, `logout` · admin : `dashboard`, `users`, `users-show`, `users-create`, `users-edit`, `alimentation`, `points-vente`, `stocks` · médecin : `doctor` · patient : `patient`, `carte` · proche : `proche` · admin et patient : `commandes` · patient, proche, médecin : `community`, `event-view`, `donate`, `blog` · tous : `profile`. Pages du module 4 : voir la section dédiée.
Les actions `*-save`, `*-delete` (POST + CSRF) et `carte-products`, `carte-points`, `carte-nearest`, `carte-order` (réponses JSON appelées par `assets/js/carte.js`) sont aussi déclarées dans `routes.php`.

### Ajouter un module (équipe)

1. Créer `app/Controllers/MonModuleController.php` (`extends Controller`, définir `$page`, `$title`, `$allowedRoles`).
2. Créer la vue `app/Views/pages/mon-module.php` (HTML + boucles d'affichage uniquement).
3. Déclarer la route dans `routes.php` et le lien dans `app/Views/partials/sidebar.php`.

## Organisation Git (rappel consignes)

- Une branche par fonctionnalité : `feature/auth`, `feature/users-crud`, `feature/profile`…
- Commits courts et explicites (`feat(users): ajout de la modification`), Pull Request relue par un autre membre, fusion dans `main`.
- Suivre chaque tâche dans le **GitHub Project Board** (To do / In progress / Done) et lier les cartes aux PR.
- La validation se fait sur **une seule machine** : vérifier l'installation complète depuis ce README avant la séance.

## Limites connues

- La carte charge ses tuiles depuis `tile.openstreetmap.org` (connexion Internet requise ; la CSP l'autorise explicitement). Pas de géocodage : l'admin saisit latitude et longitude.
- Une alimentation appartient à un patient (`alimentation.id_patient`) ; côté carte, un patient voit les produits vendus dans au moins un point de vente (sans les données du patient propriétaire).
- Une commande vaut toujours 1 unité ; le statut `annulee` existe en base mais aucune action d'annulation n'est encore proposée.
- Les modules rendez-vous, médicaments, documents et actualités ne sont pas inclus : leurs zones affichent un état vide.
- Les sessions existantes d'un utilisateur ne sont pas révoquées après un changement de mot de passe par jeton (pas de table de sessions).


## Module 6 : Blog, Réaction & Commentaire (espace communautaire)

Les patients, les proches et les médecins partagent leur expérience dans un blog, comme une publication : les autres réagissent (J'aime, Love, Courage, Soutien) et commentent. **Chaque blog est validé par l'administrateur avant d'être visible.**

### Installation

- **Installation neuve** : importer uniquement `database/database.sql` (il contient déjà les tables `blog`, `reaction`, `commentaire`). `database/module6_blog_reaction.sql` reste fourni pour ajouter seulement ces 3 tables à une base existante.
- **Base déjà installée avec l'ancienne version du module 6** : importer **une seule fois** `database/module6_migration_validation_commentaires.sql` (ajoute les statuts de validation, le motif de refus et la table `commentaire` ; les blogs et réactions existants sont conservés, les blogs déjà publiés restent publiés).
- Front-Office : `http://localhost/vie/index.php?page=blog` (lien « Blog » de la barre de navigation).
- Back-Office (compte admin) : menus **Blogs**, **Réactions** et **Commentaires** de la barre latérale.

Une seule base de données (`BaseDeVie`) pour tout le site.

### Tables et jointures

| Table | Colonnes principales | Liens |
|---|---|---|
| `blog` | `id_blog`, `titre`, `contenu`, `statut` (`en_attente` / `publie` / `refuse`), `raison_refus`, `id_auteur`, dates | `id_auteur` -> `users.id` |
| `reaction` | `id_reaction`, `id_blog`, `id_auteur`, `type` | `id_blog` -> `blog`, `id_auteur` -> `users.id`, clé unique `(id_blog, id_auteur)` |
| `commentaire` | `id_commentaire`, `id_blog`, `id_auteur`, `contenu`, dates | `id_blog` -> `blog`, `id_auteur` -> `users.id` |

Jointures : `BlogModel::search()` (blog + users + reaction), `ReactionModel::findByBlog()` / `search()` (reaction + users / blog), `CommentModel::findByBlog()` / `search()` (commentaire + users / blog).
Supprimer un blog supprime ses réactions et ses commentaires (`ON DELETE CASCADE`).

### Validation par l'administrateur

```
utilisateur écrit  ->  en_attente  --Accepter-->  publie   (visible par la communauté)
                                   --Décliner-->  refuse   (+ motif facultatif, visible par l'auteur)
publie  --Décliner--> refuse        refuse  --Accepter--> publie
l'auteur modifie son blog  ->  retour en_attente (nouvelle validation)
```

- L'auteur suit l'état de ses blogs dans **Mes blogs** (étiquettes « En attente de validation », « Refusé » + motif).
- Un blog non publié n'est visible que par son auteur et par l'administrateur ; on ne peut ni réagir ni commenter dessus.
- Les blogs créés par l'administrateur depuis le Back-Office sont publiés directement (statut au choix).
- Dans le Back-Office, les blogs « en attente » apparaissent en premier ; le bouton « À valider (N) » filtre la liste.

### CRUD

| | Front-Office | Back-Office (admin) |
|---|---|---|
| **Blog** | Lire (publiés), créer, modifier, supprimer **ses** blogs (`blog`, `blog-show`, `blog-create`, `blog-edit`, `blog-delete`) | Lister/filtrer, voir, créer, modifier, supprimer, **accepter / décliner** (`admin-blogs`, `admin-blog-*`, `admin-blog-moderate`) |
| **Réaction** | Créer, changer ou retirer sa réaction (`react`) | Lister/filtrer, supprimer (`admin-reactions`, `admin-reaction-delete`) |
| **Commentaire** | Créer, modifier le sien, supprimer (`comment-create`, `comment-edit`, `comment-delete`) | Lister/rechercher, supprimer (`admin-comments`, `admin-comment-delete`) |

### Règles métier

- Écrivent un blog : **patients, proches et médecins**. La lecture des blogs publiés est ouverte à tous, réagir et commenter demandent d'être connecté.
- **3 blogs maximum par jour** et par utilisateur ; **20 commentaires maximum par jour** et par utilisateur.
- **Une réaction par utilisateur et par blog** (clé unique SQL + `ReactionModel::toggle()`) : recliquer sur sa réaction la retire, cliquer sur une autre la remplace.
- On **ne réagit pas à son propre blog** (mais on peut répondre aux commentaires).
- Un commentaire se **modifie** par son auteur ; il se **supprime** par son auteur, par l'auteur du blog ou par l'administrateur.
- Titre : 5 à 200 caractères avec au moins une lettre ; contenu : 20 à 5000 ; commentaire : 2 à 1000 (validation JS `forms.js` + PHP `BlogValidator` / `CommentValidator`).

### Fichiers du module

```
database/              module6_blog_reaction.sql, module6_migration_validation_commentaires.sql
app/Models/            BlogModel.php, ReactionModel.php, CommentModel.php
app/Core/              BlogValidator.php, CommentValidator.php
app/Controllers/       FrontController.php (base pages publiques), BlogController.php, ReactionController.php, CommentController.php,
                       AdminBlogController.php, AdminReactionController.php, AdminCommentController.php
app/Views/blog/        index.php, show.php, form.php, comment-form.php                     (Front-Office)
app/Views/pages/       admin-blogs.php, admin-blog-show.php, admin-blog-form.php,
                       admin-reactions.php, admin-comments.php                              (Back-Office)
assets/css/blog.css
```

Fichiers communs modifiés lors de l'intégration (quelques lignes chacun) : `routes.php`, `app/Views/partials/sidebar.php`, `app/Views/partials/head.php`, `includes/navbar.php`, `includes/head.php`, `database/database.sql`.

### Scénario de test

1. Connecté en **patient** (compte A) : Blog -> *Écrire un blog* -> message « envoyé, en attente de validation ». Le blog n'apparaît pas dans la liste publique, mais dans **Mes blogs** avec l'étiquette « En attente ».
2. Connecté en **proche** (compte B) : le blog de A n'est pas visible.
3. En **admin** -> *Blogs* : le blog apparaît en premier, « En attente ». Cliquer **Accepter**.
4. Compte B : le blog est visible. Réagir « Courage » (recliquer = retirer, « Love » = remplacer), puis **commenter**.
5. Compte A (auteur) : répondre au commentaire, supprimer un commentaire de B (autorisé car c'est son blog). Compte **médecin** : commenter aussi.
6. Compte A : **Modifier** son blog -> il repasse « en attente » (invisible pour B jusqu'à nouvelle validation).
7. Admin : **Décliner** le blog avec un motif -> A voit « Refusé » + le motif dans *Mes blogs*.
8. Admin -> *Commentaires* : rechercher un mot, supprimer un commentaire ; *Réactions* : filtrer par type.
9. Compte A : tenter un 4e blog dans la journée -> message de limite atteinte.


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

## Modules importés de PW : Rendez-vous, Diagnostics, Mises à jour, Messagerie, Google Agenda

Pages : `appointments` (rendez-vous, export .ics, visio Jitsi, synchronisation Google Agenda), `diagnostics`, `updates` (mises à jour pour les proches), `messages` (messagerie médecin ↔ patient / proche, temps réel via Pusher ou actualisation toutes les 4 s). Tables : `appointments`, `diagnostics`, `mise_a_jour`, `conversations`, `messages`, `google_accounts`, `calendar_events` + colonnes `users.share_diagnostics` et `users.share_messages`.

- **Installation neuve** : importer `database/database.sql` (crée la base `BaseDeVie` avec tous les modules).
- **Base `BaseDeVie` déjà installée** : importer UNE fois `database/pw_import_rdv_diagnostics_messagerie_google.sql` (réexécutable sans danger), puis, pour le blog, `database/module6_migration_validation_commentaires.sql` (statut `masque` → `refuse`, colonne `raison_refus`, table `commentaire`).
- Clés Pusher / Google : à renseigner dans `config.local.php` (modèle : `config.local.example.php`). URI de redirection Google : `http://localhost/vie/index.php?page=google-callback`.
- Pusher (facultatif) : télécharger `https://js.pusher.com/8.4.0/pusher.min.js` vers `assets/js/pusher.min.js` (la CSP n'autorise que les scripts locaux).

## Module 4 : métier avancé « Analyse des dons » et reçu PDF

- **Analyse des dons** (admin → *Analyse des dons*, route `donations-analytics`) : total, don moyen / médian, donateurs fidèles, taux de confirmation ; histogramme mensuel + moyenne mobile 3 mois + **prévision** du mois suivant (régression linéaire) ; objectifs par événement avec projection (atteint / sur la bonne voie / à surveiller / à risque) ; origine des dons ; profil des montants ; meilleurs donateurs ; jours les plus généreux ; **dons atypiques** (z-score ≥ 2) ; recommandations automatiques en français. Filtres période (3/6/12/24 mois) et événement. Graphiques en SVG générés côté serveur (compatibles avec la CSP, imprimables). Code : `app/Models/DonationAnalytics.php`, `app/Core/SvgChart.php`, vue `donations-analytics.php`.
- **Reçu PDF** : généré à la confirmation du paiement (`app/Core/SimplePdf.php`, `ReceiptPdf.php`, `ReceiptService.php`, aucune bibliothèque à installer). Après un paiement réussi, le donateur est redirigé vers son reçu avec le bouton « Télécharger le reçu (PDF) » ; un e-mail de confirmation est aussi envoyé (journalisé dans `storage/mails.log` en mode `log`). Le reçu contient numéro, montant en chiffres et en lettres, mode de règlement, référence de transaction et **code d'authenticité** (HMAC ; facultatif : `receipt_secret` dans `config.local.php`). Routes : `donation-receipt-pdf` (donateur, son propre don uniquement) et `donations-receipt-pdf` (admin).

## Assistant IA (chatbot) : patients, proches, médecins

- **Architecture** (coût 0 €) : widget (`assets/js/chatbot.js`) → `index.php?page=chatbot-ask` (PHP MVC, CSRF, limite de débit par session) → `ChatService` : détection de langue (FR / AR / EN) → **garde-fou d'urgence** (`SafetyGuard`) → **RAG** BM25 sur `app/Knowledge/*.md` (`KnowledgeBase`) → modèle gratuit via **OpenRouter** (`LlmClient`, modèle `openrouter/free`). Sans clé ou si l'API est indisponible : **mode hors-ligne** (réponse issue de la base de connaissances).
- **Clé API** : dans `config.local.php` (`'chatbot' => ['api_key' => 'sk-or-v1-...']`, fichier ignoré par Git) ou variable d'environnement `OPENROUTER_API_KEY`. Elle n'est jamais envoyée au navigateur.
- **Enrichir les connaissances** : ajouter des fichiers `.md` dans `app/Knowledge/` (sections `##`, ligne `Mots-clés:` multilingue). Aucun réindexage.
- **Confidentialité** : seules la question et les extraits de contexte partent vers l'API (aucun nom, e-mail ni donnée de dossier). Les modèles gratuits peuvent conserver les requêtes : l'interface invite à ne pas saisir de données personnelles.
- L'assistant ne pose pas de diagnostic et renvoie vers le 190 (SAMU) en cas de symptôme grave.
