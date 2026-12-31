-- Module 6 : métiers « IA / API externes » (traduction automatique des publications).
-- À importer APRÈS module6_blog_reaction.sql (la table blog doit exister). Aucune donnée n'est insérée.
-- La détection de publications similaires et la lecture vocale n'ont pas besoin de table :
-- la similarité est calculée à la demande et l'audio est mis en cache dans storage/audio/.
USE BaseDeVie;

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
