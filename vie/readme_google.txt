GOOGLE AGENDA + VISIO JITSI — mode d'emploi

1) BASE DE DONNEES (une seule fois)
   phpMyAdmin > base projetv > onglet SQL > coller database/migration_calendar.sql > Exécuter.
   Contrôle : SHOW TABLES;  doit lister google_accounts et calendar_events,
              SHOW COLUMNS FROM appointments LIKE 'meeting_url';  doit renvoyer une ligne.
   IMPORTANT : sans cette migration, la page Rendez-vous affiche une erreur.

2) FICHIERS : copier le contenu de ce zip dans htdocs/vie. NE PAS remplacer config.php ni config.local.php.

3) GOOGLE CLOUD (console.cloud.google.com), les libellés peuvent varier légèrement :
   a. Créer un projet "VIE".
   b. APIs et services > Bibliothèque > "Google Calendar API" > Activer.
   c. Écran de consentement OAuth (menu "Google Auth Platform") :
      - Type d'utilisateur : Externe ; nom de l'application : VIE ; e-mail d'assistance : le vôtre.
      - Audience : état "Test". Ajouter comme UTILISATEURS TEST toutes les adresses Gmail
        qui vont se connecter (médecin de test, patient de test, vous).
      - Accès aux données (scopes) : ajouter
          https://www.googleapis.com/auth/calendar.events
          https://www.googleapis.com/auth/calendar.freebusy
   d. Identifiants > Créer des identifiants > ID client OAuth > Application Web :
      - URI de redirection autorisé (EXACTEMENT) :
          http://localhost/vie/index.php?page=google-callback
      - Copier l'ID client et le code secret.

4) config.local.php : ajouter le bloc (modèle : config.local.example.php)
    'google' => [
        'client_id'     => 'xxxx.apps.googleusercontent.com',
        'client_secret' => 'xxxx',
    ],
   (si votre site n'est pas sur http://localhost/vie, ajouter 'redirect_uri' => '...' identique à celui déclaré chez Google)

5) TEST : page Rendez-vous > carte "Google Agenda" > Connecter.
   Google affiche "application non validée" : normal en mode Test > Continuer.
   Les rendez-vous CONFIRMES apparaissent dans l'agenda ("Consultation médicale (VIE)").

LIMITE DU MODE TEST : l'autorisation expire au bout de 7 jours. Il suffit de reconnecter
(la carte affiche alors "Non connecté"). Aucun impact sur les rendez-vous eux-mêmes.

SANS GOOGLE : l'export .ics (bouton "Ajouter à mon agenda") et le lien de visio Jitsi
fonctionnent sans aucune configuration.
