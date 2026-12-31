-- ============================================================
-- MODULE 6 : MIGRATION DE VALIDATION DES BLOGS ET COMMENTAIRES
-- Base cible : BaseDeVie
--
-- Cette migration :
--   1. accepte temporairement l'ancien statut 'masque' ;
--   2. convertit les blogs 'masque' en 'refuse' ;
--   3. utilise la nouvelle colonne 'raison_refus' ;
--   4. conserve l'ancienne colonne 'motif_refus' si elle existe ;
--   5. copie les anciens motifs vers 'raison_refus' lorsqu'ils existent ;
--   6. crée la table 'commentaire' si elle n'existe pas.
--
-- À importer dans phpMyAdmin après avoir sélectionné la base BaseDeVie.
-- Faites une sauvegarde de la base avant toute migration.
-- ============================================================

USE `BaseDeVie`;

-- 1. Élargir temporairement l'ENUM pour permettre la conversion
-- de l'ancien statut 'masque'.
ALTER TABLE `blog`
    MODIFY `statut` ENUM('en_attente','publie','refuse','masque')
    NOT NULL DEFAULT 'en_attente';

-- 2. Convertir les anciens blogs masqués en blogs refusés.
UPDATE `blog`
SET `statut` = 'refuse'
WHERE `statut` = 'masque';

-- 3. Fixer la liste définitive des statuts.
ALTER TABLE `blog`
    MODIFY `statut` ENUM('en_attente','publie','refuse')
    NOT NULL DEFAULT 'en_attente';

-- 4. Ajouter 'raison_refus' uniquement si la colonne n'existe pas.
-- L'ancienne colonne 'motif_refus' n'est ni supprimée ni renommée.
SET @col_raison_refus_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blog'
      AND COLUMN_NAME = 'raison_refus'
);

SET @sql_add_raison_refus = IF(
    @col_raison_refus_exists = 0,
    'ALTER TABLE `blog` ADD COLUMN `raison_refus` VARCHAR(255) NULL AFTER `statut`',
    'SELECT ''La colonne raison_refus existe déjà : aucune création nécessaire'' AS information'
);

PREPARE stmt_add_raison_refus FROM @sql_add_raison_refus;
EXECUTE stmt_add_raison_refus;
DEALLOCATE PREPARE stmt_add_raison_refus;

-- 5. Si l'ancienne colonne 'motif_refus' existe, copier ses valeurs
-- dans 'raison_refus' sans écraser les valeurs déjà présentes.
SET @col_motif_refus_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blog'
      AND COLUMN_NAME = 'motif_refus'
);

SET @sql_copy_motif = IF(
    @col_motif_refus_exists > 0,
    'UPDATE `blog` SET `raison_refus` = `motif_refus` WHERE `raison_refus` IS NULL AND `motif_refus` IS NOT NULL',
    'SELECT ''Ancienne colonne motif_refus absente : aucune copie nécessaire'' AS information'
);

PREPARE stmt_copy_motif FROM @sql_copy_motif;
EXECUTE stmt_copy_motif;
DEALLOCATE PREPARE stmt_copy_motif;

-- 6. Créer la table des commentaires si elle n'existe pas.
-- Les clés étrangères supposent que blog.id_blog et users.id
-- ont des types compatibles avec INT UNSIGNED.
CREATE TABLE IF NOT EXISTS `commentaire` (
    `id_commentaire` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_blog` INT UNSIGNED NOT NULL,
    `id_auteur` INT UNSIGNED NOT NULL,
    `contenu` VARCHAR(1000) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id_commentaire`),
    KEY `idx_commentaire_blog` (`id_blog`, `created_at`),
    KEY `idx_commentaire_auteur` (`id_auteur`, `created_at`),

    CONSTRAINT `fk_commentaire_blog`
        FOREIGN KEY (`id_blog`)
        REFERENCES `blog` (`id_blog`)
        ON DELETE CASCADE,

    CONSTRAINT `fk_commentaire_auteur`
        FOREIGN KEY (`id_auteur`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Vérification de la structure finale.
SHOW COLUMNS FROM `blog`;
SHOW TABLES LIKE 'commentaire';

-- FIN DE LA MIGRATION
