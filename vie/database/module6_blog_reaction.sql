-- Module 6 : Blog, Réaction & Commentaire (espace communautaire patients / proches / médecins)
-- INSTALLATION NEUVE : à importer APRÈS database/database.sql (la table users doit exister).
-- Si vous avez déjà importé une ancienne version de ce fichier, importez plutôt
-- database/module6_migration_validation_commentaires.sql (une seule fois).
USE BaseDeVie;

-- Un blog = une expérience publiée par un utilisateur.
-- statut : 'en_attente' = envoyé, pas encore visible ; 'publie' = accepté par l'administrateur ;
--          'refuse' = décliné par l'administrateur (raison_refus facultatif).
CREATE TABLE IF NOT EXISTS blog (
    id_blog INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre VARCHAR(200) NOT NULL,
    contenu TEXT NOT NULL,
    statut ENUM('en_attente','publie','refuse') NOT NULL DEFAULT 'en_attente',
    raison_refus VARCHAR(255) NULL,
    id_auteur INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id_blog),
    KEY idx_blog_auteur (id_auteur),
    KEY idx_blog_statut_date (statut, created_at),
    CONSTRAINT fk_blog_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Une réaction = un geste de soutien sous un blog.
-- La clé unique impose : 1 réaction par utilisateur et par blog.
CREATE TABLE IF NOT EXISTS reaction (
    id_reaction INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    id_auteur INT UNSIGNED NOT NULL,
    type ENUM('like','love','courage','soutien') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_reaction),
    UNIQUE KEY uq_reaction_blog_auteur (id_blog, id_auteur),
    KEY idx_reaction_auteur (id_auteur),
    CONSTRAINT fk_reaction_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE,
    CONSTRAINT fk_reaction_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un commentaire = une réponse écrite sous un blog publié (comme sous une publication Facebook).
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
