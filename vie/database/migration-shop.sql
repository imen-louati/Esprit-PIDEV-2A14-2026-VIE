-- À exécuter sur une base BaseDeVie EXISTANTE (phpMyAdmin > SQL) pour ajouter le module
-- Alimentation / Points de vente / Commandes. Sans effet si les tables existent déjà.
USE BaseDeVie;

-- ---------------------------------------------------------------
-- Module Alimentation / Points de vente / Commandes
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS alimentation (
    id_alim INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_patient INT UNSIGNED NOT NULL,
    regime VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_alim),
    KEY idx_alimentation_patient (id_patient),
    CONSTRAINT fk_alimentation_patient FOREIGN KEY (id_patient) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS point_vente (
    id_pv INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    adresse VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,
    PRIMARY KEY (id_pv),
    KEY idx_point_vente_ville (ville)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS alim_point_vente (
    id_alim INT UNSIGNED NOT NULL,
    id_pv INT UNSIGNED NOT NULL,
    prix DECIMAL(10,3) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id_alim, id_pv),
    KEY idx_apv_pv (id_pv),
    CONSTRAINT fk_apv_alim FOREIGN KEY (id_alim) REFERENCES alimentation (id_alim) ON DELETE CASCADE,
    CONSTRAINT fk_apv_pv FOREIGN KEY (id_pv) REFERENCES point_vente (id_pv) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pas de clés étrangères sur id_alim / id_pv : l'historique des commandes reste
-- intact même si un produit ou un point de vente est supprimé plus tard.
-- Les commandes d'un patient disparaissent avec son compte.
CREATE TABLE IF NOT EXISTS commande (
    id_commande INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_patient INT UNSIGNED NOT NULL,
    id_alim INT UNSIGNED NOT NULL,
    id_pv INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL DEFAULT 1,
    prix_unitaire DECIMAL(10,3) DEFAULT NULL,
    statut ENUM('validee','annulee') NOT NULL DEFAULT 'validee',
    date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_commande),
    KEY idx_commande_patient (id_patient),
    KEY idx_commande_alim_pv (id_alim, id_pv),
    CONSTRAINT fk_commande_patient FOREIGN KEY (id_patient) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
