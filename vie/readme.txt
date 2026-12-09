PROJET VIE — version complète avec module Rendez-vous / Diagnostics / Mises à jour proche

CONTENU : tous les fichiers PHP, CSS, JS et SQL du projet.
NON INCLUS (fichiers binaires, gardez les vôtres) :
  assets/img/logo-vie.png
  assets/img/logo-vie-clair.png
  assets/img/hero-vie.svg
  assets/img/video-poster.svg
  assets/video/vie-presentation.mp4

INSTALLATION
1. Dézippez et copiez le contenu du dossier "vie" dans htdocs/vie (acceptez le remplacement).
   NE SUPPRIMEZ PAS votre dossier assets/img ni assets/video.
2. Base de données :
   - Base projetV DÉJÀ créée avec users + password_resets : exécutez UNE SEULE FOIS
     database/migration_modules.sql dans phpMyAdmin (base projetV, onglet SQL).
   - Base inexistante : importez database/database.sql (contient tout).
3. Ouvrez http://localhost/vie/index.php?page=login
4. Le premier compte créé devient administrateur.
