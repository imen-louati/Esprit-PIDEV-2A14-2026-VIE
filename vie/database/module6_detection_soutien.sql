-- Module 6 : métier « Détection des commentaires et des blogs nécessitant un soutien ».
-- INSTALLATION NEUVE : à importer APRÈS module6_blog_reaction.sql (tables users, blog et commentaire). Aucune donnée n'est insérée.
-- Si la table signalement existe déjà (version « commentaires » seulement), importez plutôt, une seule fois,
-- database/module6_detection_soutien_blogs.sql.
USE BaseDeVie;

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
