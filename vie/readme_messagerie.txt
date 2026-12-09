MESSAGERIE VIE (API Pusher) — mode d'emploi

DEJA INCLUS DANS CE ZIP : tout le code, config.php (avec chargement de config.local.php),
config.local.example.php, .gitignore, migration SQL.

A FAIRE :
1) Base de données (phpMyAdmin > base projetv > onglet SQL), UNE SEULE FOIS :
   - base déjà existante : exécuter database/migration_messagerie.sql
   - base inexistante : importer database/database.sql (contient tout)
2) Compte gratuit sur pusher.com > Channels > Create app (cluster eu)
   > App Settings : cocher "Enable client events".
3) Copier config.local.example.php en config.local.php et y coller app_id, key, secret.
4) Télécharger https://js.pusher.com/8.4.0/pusher.min.js
   et l'enregistrer sous assets/js/pusher.min.js
5) Conserver vos images : assets/img/* et assets/video/* (non inclus dans ce zip).

Sans les étapes 2 à 4 la messagerie fonctionne quand même (actualisation toutes les 4 s).
