-- Module 6 : MIGRATION du métier de détection, pour analyser aussi les BLOGS.
-- À importer UNE SEULE FOIS dans phpMyAdmin si vous avez déjà importé module6_detection_soutien.sql (commentaires seulement).
-- Les signalements existants sont conservés. Une seconde exécution affiche « Duplicate column » : c'est sans danger.
USE BaseDeVie;

ALTER TABLE signalement
    ADD COLUMN type ENUM('commentaire','blog') NOT NULL DEFAULT 'commentaire' AFTER id_signalement,
    ADD COLUMN id_blog INT UNSIGNED NULL AFTER id_commentaire,
    ADD UNIQUE KEY uq_signalement_blog (id_blog),
    ADD CONSTRAINT fk_signalement_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE SET NULL;
