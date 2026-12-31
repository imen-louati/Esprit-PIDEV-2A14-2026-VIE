# VIE — Plateforme de santé et bien-être inclusif

Projet universitaire ESPRIT (Technologies Web 2A, 2026-2027) — groupe **ALTHEA**.
VIE accompagne les patients atteints de cancer, leurs proches et les médecins : information, suivi et coordination.

## Périmètre de cette version

- Intégration des templates **Front-Office** (`includes/` + `require_once`) et **Back-Office** (MVC : `app/Controllers`, `app/Views/pages`, `layout.php`, `partials/`, `$currentPage`).
- **Module Gestion des utilisateurs / métiers** avec **une seule table métier : `users`** (plus `password_resets` pour la réinitialisation du mot de passe). Aucune donnée n'est pré-remplie : les comptes sont créés depuis l'application.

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
3. Ouvrir phpMyAdmin → onglet **SQL** → coller le contenu de `database/database.sql` (crée la base `projetV` et les tables, sans données).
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
  Controllers/         Controller (base), Auth, Dashboard, Users, Profile, Doctor, Patient, Proche
  Views/
    layout.php         assemble head, sidebar, header, $content, footer, scripts
    partials/          head, sidebar, header, footer, scripts
    pages/             vues Back-Office
    auth/              connexion, inscription, mot de passe oublié, réinitialisation
assets/                css, js, img
database/database.sql  schéma (sans données)
storage/               journal des e-mails (développement)
```

### Pages (`index.php?page=...`)

`home`, `login`, `register`, `forgot-password`, `reset-password`, `logout` · admin : `dashboard`, `users`, `users-show`, `users-create`, `users-edit` · médecin : `doctor` · patient : `patient` · proche : `proche` · tous : `profile`.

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

- Les modules rendez-vous, médicaments, documents, centres et actualités ne sont pas inclus : leurs zones affichent un état vide.
- Les sessions existantes d'un utilisateur ne sont pas révoquées après un changement de mot de passe par jeton (pas de table de sessions).


## Module 6 : Blog, Réaction & Commentaire (espace communautaire)

Les patients, les proches et les médecins partagent leur expérience dans un blog, comme une publication : les autres réagissent (J'aime, Love, Courage, Soutien) et commentent. **Chaque blog est validé par l'administrateur avant d'être visible.**

### Installation

- **Installation neuve** : importer `database/database.sql`, puis `database/module6_blog_reaction.sql` (crée `blog`, `reaction`, `commentaire`).
- **Base déjà installée avec l'ancienne version du module 6** : importer **une seule fois** `database/module6_migration_validation_commentaires.sql` (ajoute les statuts de validation, le motif de refus et la table `commentaire` ; les blogs et réactions existants sont conservés, les blogs déjà publiés restent publiés).
- Front-Office : `http://localhost/vie/index.php?page=blog` (lien « Blog » de la barre de navigation).
- Back-Office (compte admin) : menus **Blogs**, **Réactions** et **Commentaires** de la barre latérale.

Une seule base de données (`projetV`) pour tout le site.

### Tables et jointures

| Table | Colonnes principales | Liens |
|---|---|---|
| `blog` | `id_blog`, `titre`, `contenu`, `statut` (`en_attente` / `publie` / `refuse`), `motif_refus`, `id_auteur`, dates | `id_auteur` -> `users.id` |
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

Fichiers existants modifiés (quelques lignes chacun) : `routes.php`, `app/Views/partials/sidebar.php`, `app/Views/partials/head.php`, `includes/navbar.php`, `includes/head.php`.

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


## Module 6 (suite) : métiers avancés « IA / API externes »

Cinq métiers s'ajoutent au blog. Ce sont des traitements de données (calcul, appel d'API, cache), pas des contrôles de saisie.

| Métier | Technique | Clé d'API | Où le voir |
|---|---|---|---|
| **1. Détection des publications similaires** | Calcul local en traitement du langage : cosinus des fréquences de mots + Jaccard des suites de 3 mots (contenu), ressemblance du titre, mots-clés communs. Score global = 60 % contenu + 20 % titre + 20 % mots-clés. | Aucune (rien ne quitte le serveur) | Front : bloc « Publications similaires » sous un blog. Back : panneau sur la fiche d'un blog + page **Comparer** (3 jauges, phrases communes surlignées). |
| **2. Traduction automatique** | DeepL (API v2) ou Google Cloud Translation (API v2), français / arabe / anglais. Mode `auto` : DeepL puis Google en secours. Cache en base (`blog_traduction`) : un blog n'est traduit qu'une fois par langue ; modifié, il est retraduit. | DeepL ou Google | Front : boutons de langue sous le titre (utilisateur connecté). |
| **3. Lecture vocale** | Google Cloud Text-to-Speech (MP3). Texte coupé en morceaux < 5 000 octets, audio mis en cache dans `storage/audio/`. Sans clé ou en cas de panne : voix du navigateur (Web Speech API). | Google (facultative) | Front : bouton « Écouter » + vitesse. |
| **4. Résumé intelligent des discussions** | Calcul local, sans API : chiffres (commentaires, participants, période, plus actif, rôles), thèmes (mots présents dans le plus de commentaires), ton (% de commentaires de soutien, d'inquiétude, de conseil, de partage d'expérience ; lexiques FR/EN/AR), 3 points clés extraits (score par fréquence documentaire, sans redondance), réaction dominante. | Aucune | Front : carte « Résumé de la discussion » au-dessus des commentaires. Back : même résumé sur la fiche d'un blog. |
| **5. Résumé IA d'un blog long** | Bouton « ✨ Résumer ce blog » pour les blogs d'au moins 300 caractères : une IA rédige un résumé de 2 à 4 phrases + 3 points clés, dans la langue affichée (original ou traduction). Fournisseurs : Google Gemini (clé gratuite) puis Claude (facultatif). Sans clé ou en cas de panne : résumé par extraction des phrases clés, sans IA. Résultat gardé en base (`blog_resume`). Le texte du blog est isolé dans des balises et la réponse est affichée échappée (protection contre l'injection de consignes). | Gemini (gratuite) ou Claude, facultatives | Front : bouton dans la barre sous le titre (utilisateur connecté). |

### Installation

1. Importer `database/module6_metiers_ia.sql` (crée `blog_traduction`). Les métiers 1 et 3 n'ont pas besoin d'autre table.
2. Copier `config.local.example.php` en `config.local.php` (ignoré par Git) et renseigner les clés. Variables d'environnement acceptées : `DEEPL_API_KEY`, `GOOGLE_API_KEY`, `GOOGLE_TTS_API_KEY`.
   - DeepL : compte API Free (`api-free.deepl.com`) ou Pro (`'deepl_url' => 'https://api.deepl.com/v2/translate'`).
   - Résumé IA : créer une clé gratuite sur https://aistudio.google.com (*Get API key*) et la mettre dans `blog_summary` → `gemini_key`. Le nom du modèle (`gemini_models`) peut changer : si Google le renomme, corrigez-le dans `config.php`.
   - Google : activer *Cloud Translation API* et *Cloud Text-to-Speech API*, créer une clé d'API restreinte à ces deux API.
3. Le dossier `storage/audio/` doit être inscriptible par PHP.
4. Les seuils de similarité (30 / 60 / 85 %), le nombre de blogs comparés et les réglages du résumé se règlent dans `config.php` (`ia`).

Sans aucune clé le site fonctionne : le message « clé non configurée » s'affiche pour la traduction et la lecture se fait avec la voix du navigateur.

### Auto-test (sans base, sans clé, sans réseau)

```
php tests/ia_selftest.php
```

### Fichiers ajoutés

```
database/module6_metiers_ia.sql
app/Core/        TextTools.php, SimilarityService.php, TranslationService.php, TextToSpeechService.php, HttpClient.php, ApiException.php
app/Models/      TranslationModel.php (+ BlogModel::findCandidates)
app/Views/pages/ admin-blog-compare.php (+ panneau dans admin-blog-show.php)
app/Views/blog/  show.php modifié (langues, lecteur audio, blogs similaires)
assets/js/ia.js, assets/css/blog.css (fin du fichier)
app/Core/DiscussionSummaryService.php, app/Views/partials/discussion_summary.php
app/Core/BlogSummaryService.php, app/Models/BlogSummaryModel.php
includes/bootstrap_cli.php, tests/ia_selftest.php, config.local.example.php
```

Routes ajoutées : `blog-audio` (Front, connecté), `admin-blog-compare` (admin). Le paramètre `lang` de `blog-show` (`fr`, `ar`, `en`) affiche la traduction.

### Scénario de test

1. **Similarité** : avec deux comptes, publier deux blogs presque identiques (l'un accepté par l'admin). Admin → *Blogs* → ouvrir le second : le panneau « Publications similaires » donne le pourcentage et l'étiquette (Sujet voisin / Très proche / Doublon probable). Cliquer **Comparer** : jauges et phrases communes surlignées. Sur le blog publié, les lecteurs voient le bloc « Publications similaires ».
2. **Traduction** : connecté, ouvrir un blog publié → cliquer *العربية* : le texte s'affiche (écriture de droite à gauche) avec la mention « Traduit automatiquement… ». Recharger : la traduction vient du cache (aucun nouvel appel d'API). Modifier le blog : la traduction est refaite.
3. **Lecture vocale** : cliquer *Écouter* (première fois : quelques secondes de préparation), puis changer la vitesse. Sans clé Google, la voix du navigateur prend le relais.
4. **Résumé** : sur un blog publié, ajouter au moins 3 commentaires de comptes différents (soutien, conseil, expérience…). La carte « Résumé de la discussion » apparaît au-dessus des commentaires ; avec moins de 3 commentaires, un message indique le seuil. Le seuil et le nombre de points clés se règlent dans `config.php` (`summary_min_comments`, `summary_points`).
5. **Résumé IA d'un blog** : ouvrir un blog publié d'au moins 300 caractères (connecté) et cliquer sur *✨ Résumer ce blog*. Sans clé Gemini, un résumé par extraction s'affiche avec la mention « sans IA ». Avec la clé, le badge indique « IA · Gemini ». Pour tester avec un blog court, mettre `'min_chars' => 100` dans `config.local.php`.
6. **Sans clé / API en panne** : retirer les clés → message clair, le blog reste lisible dans sa langue d'origine.


## Module 6 (suite) : détection des commentaires et des blogs nécessitant un soutien

Repère les commentaires et les blogs qui expriment une détresse ou un besoin de soutien et les présente, par ordre de priorité, à une personne.

> **Outil de signalement seulement.** Ce n'est ni un diagnostic psychologique, ni une évaluation de la dangerosité. Aucun texte n'est bloqué, masqué ou supprimé par ce métier : une personne lit et décide.

### Fonctionnement

| Étape | Où |
|---|---|
| 1. Le commentaire est publié, puis envoyé à l'API d'analyse (Gemini, ou Claude) | `app/Core/EmotionApiService.php` |
| 2. L'API renvoie l'intensité de 8 émotions et les expressions repérées, sans score | idem |
| 3. **Algorithme Python** : fusion avec un lexique (français, anglais, arabe), pondération, calcul du score sur 100 | `python/detresse/score.py`, `lexique.py` |
| 4. Classement : faible (< 25), moyen (25-49), élevé (50-79), urgent (80 et plus) | `score.py` |
| 5. Alerte : pastille du menu, page **Signalements**, e-mail pour les niveaux élevé et urgent | `DistressAlertService.php`, `AlertController.php` |

PHP lance le script Python et lui transmet le texte par l'entrée standard (`app/Core/DistressScorer.php`).

**Blogs.** Le titre et le contenu sont analysés dès l'envoi, avant la validation par l'administrateur : une personne en détresse est repérée même si son blog n'est pas encore publié ou s'il est refusé. Comme un blog raconte souvent une épreuve passée, les mots isolés comptent moins dans une phrase au passé (« j'avais très peur ») ou générale (« beaucoup de patients ont peur »). Les expressions de détresse gardent toute leur force.

### Calcul du score

```
score = émotions (0 à 45) + expressions (0 à 40) + contexte (0 à 15) - signes positifs (0 à 15)

émotions    = 45 x (1 - produit(1 - poids x intensité))      ex. poids : désespoir 0,90 ; épuisement 0,60 ; colère 0,25
expressions = 40 x (1 - produit(1 - poids de la catégorie))  ex. renoncement 0,80 ; perte d'espoir 0,75 ; solitude 0,55
contexte    = première personne 4 + intensité 3 + durée 3 + répétition (jusqu'à 5)
```

- La **négation** est prise en compte (« je n'ai plus peur » ne compte pas), et une phrase adressée à quelqu'un d'autre compte moins.
- Une expression critique impose un **score plancher de 85**. L'API ne peut pas l'annuler.
- Une citation que l'API aurait inventée (absente du commentaire) n'est pas prise en compte dans le score ni affichée.
- L'**indice de confiance** mesure le nombre d'indices et l'accord entre l'API et le lexique. Ce n'est pas une probabilité.

Exemple de l'énoncé, sans API : émotions 34 + expressions 32 + contexte 4 = **70, priorité élevée**.

### Installation

1. **Première installation** : importer `database/module6_detection_soutien.sql` (tables `signalement` et `habilitation_signalement`). **Métier déjà installé pour les commentaires** : importer une seule fois `database/module6_detection_soutien_blogs.sql`.
2. Installer **Python 3.8 ou plus** (sous Windows, cocher *Add Python to PATH*, puis redémarrer Apache). Aucune bibliothèque à installer. Si Python n'est pas trouvé, indiquer son chemin dans `config.local.php` : `'ia' => ['distress' => ['python_bin' => 'C:\\Python312\\python.exe']]`.
3. API : la clé de `blog_summary` (Gemini ou Claude) est réutilisée. Sans clé, le lexique local travaille seul.
4. Admin → *Signalements* : bouton **Analyser** pour les blogs et commentaires déjà présents, puis **Habiliter** les médecins autorisés.

Tests : `python tests/test_detresse.py` et `php tests/ia_selftest.php`.

### Accès et vie privée

- Voient les signalements : l'administrateur et les médecins qu'il a **habilités**. Un autre médecin reçoit un 403.
- L'API reçoit le texte seul, sans nom ni identifiant ; e-mails, téléphones et liens sont masqués. Pour ne rien envoyer : `'api_enabled' => false`.
- L'e-mail d'alerte ne contient ni nom, ni texte.
- Un commentaire faible ne garde que son score. Un commentaire supprimé perd ses citations.
- Les auteurs sont informés de l'analyse sous le formulaire de commentaire. Après un message de priorité élevée ou urgente, l'auteur seul voit un message de soutien avec un numéro d'urgence (`support_message` dans `config.php`).

### En cas de panne

- API indisponible : le lexique Python prend le relais.
- Python indisponible : le commentaire est publié, marqué « pas encore analysé », et peut être relancé depuis *Signalements*.
- Commentaire adouci après coup : le signalement garde sa priorité d'origine et indique que le texte a changé.

### Limites

- Sans API, le lexique ne connaît que les tournures prévues : une détresse exprimée de façon indirecte peut lui échapper. Ajoutez des tournures dans `lexique.py`.
- Les poids et les seuils ont été choisis à la main. Ils n'ont pas été validés cliniquement ni sur de vrais commentaires.
- Le site n'est pas un service d'urgence : prévoyez qui lit les signalements, et à quelle fréquence.

### Scénario de test

1. Compte **patient** : sous un blog publié, écrire « Je suis fatigué de tous ces traitements, j'ai l'impression de ne plus avoir la force de continuer. » → commentaire publié et message de soutien.
2. Compte **admin** : pastille sur *Signalements* → **Lire** : expressions surlignées, détail du score, recommandation. L'e-mail est dans `storage/mails.log`.
3. Passer le statut à « Pris en charge », ajouter une note, enregistrer.
4. Écrire « Tu n'es pas seule, bon courage ! » → aucun signalement.
5. Compte **médecin** non habilité : `index.php?page=alerts` → 403. L'admin clique **Habiliter** → le menu apparaît chez le médecin.
6. Mettre `'python_bin' => 'inexistant'` et commenter → le commentaire est publié et apparaît « pas encore analysé ».
