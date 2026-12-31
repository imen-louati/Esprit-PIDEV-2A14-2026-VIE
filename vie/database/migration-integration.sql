-- ============================================================
-- MIGRATION D'INTÉGRATION : base BaseDeVie DÉJÀ installée (tables users, diagnostics, blog, commentaire présentes).
-- Ajoute ce qui manque pour la version intégrée :
--   1. historique évolutif des diagnostics      2. analyses jointes aux diagnostics
--   3. traductions et résumés de blogs          4. signalements (détection du besoin de soutien)
--   5. articles et catégories
--   6. centres, équipements, réservations et avis
-- Réexécutable sans danger : rien n'est supprimé ni dupliqué. Sauvegardez la base avant.
-- Base neuve : n'utilisez PAS ce fichier, importez seulement database.sql.
-- ============================================================
USE `BaseDeVie`;

-- 1. Colonnes (ajout conditionnel)
SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diagnostics' AND COLUMN_NAME = 'niveau_gravite') = 0,
    'ALTER TABLE `diagnostics` ADD COLUMN `niveau_gravite` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT ''1 Faible, 2 Modere, 3 Eleve, 4 Critique'' AFTER `stage`',
    'SELECT ''niveau_gravite existe déjà'' AS information');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diagnostics' AND COLUMN_NAME = 'symptomes_cles') = 0,
    'ALTER TABLE `diagnostics` ADD COLUMN `symptomes_cles` TEXT NULL AFTER `niveau_gravite`',
    'SELECT ''symptomes_cles existe déjà'' AS information');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diagnostics' AND COLUMN_NAME = 'traitement_prescrit') = 0,
    'ALTER TABLE `diagnostics` ADD COLUMN `traitement_prescrit` TEXT NULL AFTER `symptomes_cles`',
    'SELECT ''traitement_prescrit existe déjà'' AS information');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diagnostics' AND COLUMN_NAME = 'statut_evolution') = 0,
    'ALTER TABLE `diagnostics` ADD COLUMN `statut_evolution` ENUM(''initial'',''amelioration'',''stable'',''aggravation'') NOT NULL DEFAULT ''initial'' AFTER `traitement_prescrit`',
    'SELECT ''statut_evolution existe déjà'' AS information');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'diagnostics' AND COLUMN_NAME = 'diagnostic_parent_id') = 0,
    'ALTER TABLE `diagnostics` ADD COLUMN `diagnostic_parent_id` INT UNSIGNED NULL AFTER `statut_evolution`',
    'SELECT ''diagnostic_parent_id existe déjà'' AS information');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. Clé étrangère vers le diagnostic précédent (ajout conditionnel)
SET @sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'diagnostics' AND CONSTRAINT_NAME = 'fk_diag_parent') = 0,
    'ALTER TABLE `diagnostics` ADD CONSTRAINT `fk_diag_parent` FOREIGN KEY (`diagnostic_parent_id`) REFERENCES `diagnostics` (`id`) ON DELETE SET NULL',
    'SELECT ''fk_diag_parent existe déjà'' AS information');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. Chaînage des diagnostics déjà enregistrés : chaque fiche est reliée à la précédente
-- du même patient et du même médecin. Comme la gravité par défaut est 1 partout,
-- les fiches reliées sont « stable » et la première fiche est « initial ».
-- (Table temporaire : évite l'erreur MySQL/MariaDB « table cible déjà utilisée dans le FROM ».)
DROP TEMPORARY TABLE IF EXISTS `tmp_diag_parent`;

CREATE TEMPORARY TABLE `tmp_diag_parent` AS
SELECT d.id,
       (SELECT p.id FROM `diagnostics` p
         WHERE p.patient_id = d.patient_id AND p.doctor_id = d.doctor_id
           AND (p.created_at < d.created_at OR (p.created_at = d.created_at AND p.id < d.id))
         ORDER BY p.created_at DESC, p.id DESC LIMIT 1) AS parent_id
FROM `diagnostics` d;

UPDATE `diagnostics` g
JOIN `tmp_diag_parent` t ON t.id = g.id
SET g.diagnostic_parent_id = t.parent_id,
    g.statut_evolution = IF(t.parent_id IS NULL, 'initial', 'stable')
WHERE g.diagnostic_parent_id IS NULL;

DROP TEMPORARY TABLE IF EXISTS `tmp_diag_parent`;

-- 4. Vérification
SHOW COLUMNS FROM `diagnostics`;

-- FIN DE LA MIGRATION

CREATE TABLE IF NOT EXISTS `diagnostic_analyses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `diagnostic_id` INT UNSIGNED NOT NULL,
    `patient_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `original_name` VARCHAR(150) NOT NULL,
    `stored_name` VARCHAR(64) NOT NULL,
    `mime` VARCHAR(100) NOT NULL,
    `size_bytes` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_analyses_stored` (`stored_name`),
    KEY `idx_analyses_diagnostic` (`diagnostic_id`, `created_at`),
    KEY `idx_analyses_patient` (`patient_id`),
    CONSTRAINT `fk_analyses_diagnostic` FOREIGN KEY (`diagnostic_id`) REFERENCES `diagnostics` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_analyses_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nettoyage facultatif : si vous aviez importé l'ancienne migration « documents »
-- (module retiré), vous pouvez supprimer sa table devenue inutile :
-- DROP TABLE IF EXISTS `documents`;

SHOW COLUMNS FROM `diagnostic_analyses`;

-- FIN DE LA MIGRATION

-- Cache des traductions : un blog n'est traduit qu'une fois par langue (économie de quota DeepL / Google).
-- hash_source = SHA-256 du titre + contenu d'origine ; s'il change (blog modifié), la traduction est refaite.
CREATE TABLE IF NOT EXISTS blog_traduction (
    id_traduction INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    langue CHAR(2) NOT NULL,
    langue_source CHAR(2) NULL,
    titre VARCHAR(600) NOT NULL,
    contenu TEXT NOT NULL,
    hash_source CHAR(64) NOT NULL,
    fournisseur VARCHAR(20) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_traduction),
    UNIQUE KEY uq_traduction_blog_langue (id_blog, langue),
    CONSTRAINT fk_traduction_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cache des résumés IA : un blog n'est résumé qu'une fois par langue (économie de quota Gemini / Claude).
CREATE TABLE IF NOT EXISTS blog_resume (
    id_resume INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    langue CHAR(2) NOT NULL,
    resume TEXT NOT NULL,
    points TEXT NULL,
    fournisseur VARCHAR(20) NOT NULL,
    hash_source CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_resume),
    UNIQUE KEY uq_resume_blog_langue (id_blog, langue),
    CONSTRAINT fk_resume_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Une ligne par commentaire ou blog analysé (type). Pour un texte « faible », seuls le score et le niveau sont gardés
-- (ni émotions, ni citations) : on ne conserve pas de données sensibles inutiles.
-- niveau NULL + analyse_ok = 0 : l'analyse a échoué, le texte est à relancer.
-- id_commentaire / id_blog devient NULL si le texte est supprimé : l'équipe garde la trace du signalement, pas le texte.
CREATE TABLE IF NOT EXISTS signalement (
    id_signalement INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('commentaire','blog') NOT NULL DEFAULT 'commentaire',
    id_commentaire INT UNSIGNED NULL,
    id_blog INT UNSIGNED NULL,
    id_auteur INT UNSIGNED NOT NULL,
    analyse_ok TINYINT(1) NOT NULL DEFAULT 1,
    score TINYINT UNSIGNED NULL,
    niveau ENUM('faible','moyen','eleve','urgent') NULL,
    confiance TINYINT UNSIGNED NULL,
    emotions TEXT NULL,
    expressions TEXT NULL,
    detail TEXT NULL,
    source VARCHAR(20) NULL,
    hash_contenu CHAR(64) NOT NULL,
    contenu_modifie TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('nouveau','en_cours','traite','sans_suite') NOT NULL DEFAULT 'nouveau',
    id_moderateur INT UNSIGNED NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,

    PRIMARY KEY (id_signalement),
    UNIQUE KEY uq_signalement_commentaire (id_commentaire),
    UNIQUE KEY uq_signalement_blog (id_blog),
    KEY idx_signalement_file (statut, score),
    KEY idx_signalement_auteur (id_auteur, created_at),
    CONSTRAINT fk_signalement_commentaire FOREIGN KEY (id_commentaire) REFERENCES commentaire (id_commentaire) ON DELETE SET NULL,
    CONSTRAINT fk_signalement_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE SET NULL,
    CONSTRAINT fk_signalement_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_signalement_moderateur FOREIGN KEY (id_moderateur) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Médecins autorisés par l'administrateur à lire les signalements (« professionnels habilités »).
CREATE TABLE IF NOT EXISTS habilitation_signalement (
    id_user INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,

    PRIMARY KEY (id_user),
    CONSTRAINT fk_habilitation_user FOREIGN KEY (id_user) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Module 3 : Articles et catégories
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorie (
  id_cat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS article (
  id_art INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_cat INT UNSIGNED NOT NULL,
  id_auteur INT UNSIGNED NULL,
  titre VARCHAR(200) NOT NULL,
  contenu TEXT NOT NULL,
  vues INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_cat) REFERENCES categorie(id_cat) ON DELETE RESTRICT,
  FOREIGN KEY (id_auteur) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO categorie (nom) VALUES ('Sein'),('Poumon'),('Leucémie');

-- ---------------------------------------------------------------
-- Module 5 : Centres, équipements, réservations et avis
-- (table `centre`, distincte de `centres` utilisée par les événements du module 4)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS centre (
  id_centre INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE,
  ville VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS equipement (
  id_equip INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_centre INT UNSIGNED NOT NULL,
  nom VARCHAR(100) NOT NULL,
  etat ENUM('disponible','en panne','maintenance') NOT NULL DEFAULT 'disponible',
  FOREIGN KEY (id_centre) REFERENCES centre(id_centre) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reservation (
  id_res INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_equip INT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  date_res DATE NOT NULL,
  UNIQUE KEY uq_res (id_equip, date_res),
  FOREIGN KEY (id_equip) REFERENCES equipement(id_equip) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS avis (
  id_avis INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_centre INT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  note TINYINT UNSIGNED NOT NULL,
  commentaire VARCHAR(500) NOT NULL,
  UNIQUE KEY uq_avis (id_centre, id_user),
  FOREIGN KEY (id_centre) REFERENCES centre(id_centre) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
