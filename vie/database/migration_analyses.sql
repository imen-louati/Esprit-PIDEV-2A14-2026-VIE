-- ============================================================
-- MIGRATION : ANALYSES DU PATIENT RATTACHÉES AUX DIAGNOSTICS
-- Base cible : basaP
--
-- Crée la table 'diagnostic_analyses'. Les fichiers eux-mêmes sont stockés dans
-- storage/analyses (nom aléatoire, dossier fermé au web).
-- Doit être importée après migration_modules.sql (table 'diagnostics').
-- Peut être rejouée sans erreur. Faites une sauvegarde avant toute migration.
-- À importer dans phpMyAdmin après avoir sélectionné la base basaP.
-- ============================================================

USE `basaP`;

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
