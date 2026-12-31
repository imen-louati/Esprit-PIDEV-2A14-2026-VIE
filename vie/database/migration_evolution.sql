-- ============================================================
-- MIGRATION : HISTORIQUE ÉVOLUTIF ET COMPARAISON DES DIAGNOSTICS
-- Base cible : basaP
--
-- Ajoute à la table 'diagnostics' des indicateurs comparables :
--   niveau_gravite       1 (faible) à 4 (critique)
--   symptomes_cles       symptômes observés (un par ligne ou séparés par des virgules)
--   traitement_prescrit  traitement en cours ou ajusté
--   statut_evolution     initial | amelioration | stable | aggravation
--   diagnostic_parent_id diagnostic précédent du même patient et du même médecin
--
-- Peut être rejouée sans erreur : chaque colonne n'est créée que si elle manque.
-- À importer dans phpMyAdmin après avoir sélectionné la base basaP.
-- Faites une sauvegarde de la base avant toute migration.
-- ============================================================

USE `basaP`;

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
