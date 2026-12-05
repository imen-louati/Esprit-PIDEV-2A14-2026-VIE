-- Module 6 : MIGRATION pour une base déjà installée avec l'ancien module6_blog_reaction.sql
-- (statuts 'publie' / 'masque', pas de commentaires).
-- À exécuter UNE SEULE FOIS dans phpMyAdmin, onglet « Importer », sur la base projetV.
-- Vos blogs et réactions existants sont conservés : les blogs déjà publiés restent publiés.
USE projetV;

-- 1. Élargir la liste des statuts pour pouvoir convertir les anciennes valeurs
ALTER TABLE blog
    MODIFY statut ENUM('en_attente','publie','refuse','masque') NOT NULL DEFAULT 'en_attente';

-- 2. Un blog 'masque' correspond maintenant à un blog 'refuse'
UPDATE blog SET statut = 'refuse' WHERE statut = 'masque';

-- 3. Liste finale des statuts + motif de refus (facultatif)
ALTER TABLE blog
    MODIFY statut ENUM('en_attente','publie','refuse') NOT NULL DEFAULT 'en_attente',
    ADD COLUMN motif_refus VARCHAR(255) NULL AFTER statut;

-- 4. Nouvelle table des commentaires
CREATE TABLE IF NOT EXISTS commentaire (
    id_commentaire INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    id_auteur INT UNSIGNED NOT NULL,
    contenu VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id_commentaire),
    KEY idx_commentaire_blog (id_blog, created_at),
    KEY idx_commentaire_auteur (id_auteur, created_at),
    CONSTRAINT fk_commentaire_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE,
    CONSTRAINT fk_commentaire_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
