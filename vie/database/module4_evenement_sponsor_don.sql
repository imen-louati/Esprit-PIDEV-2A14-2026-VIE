-- Module 4 seul, à importer sur une base BaseDeVie existante (ne touche pas à users).
USE BaseDeVie;

CREATE TABLE IF NOT EXISTS centres (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS evenements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre VARCHAR(150) NOT NULL,
    type ENUM('sensibilisation','depistage','conference','collecte','autre') NOT NULL DEFAULT 'sensibilisation',
    description TEXT NOT NULL,
    event_date DATETIME NOT NULL,
    lieu VARCHAR(150) NOT NULL,
    centre_id INT UNSIGNED DEFAULT NULL,
    goal_amount DECIMAL(10,2) DEFAULT NULL,
    capacite INT UNSIGNED DEFAULT NULL,
    status ENUM('pending','published','rejected','cancelled') NOT NULL DEFAULT 'pending',
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_evenements_status_date (status, event_date),
    KEY idx_evenements_creator (created_by),
    CONSTRAINT fk_evenements_centre FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE SET NULL,
    CONSTRAINT fk_evenements_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sponsors (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    description VARCHAR(500) DEFAULT NULL,
    website VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sponsors_nom (nom),
    KEY idx_sponsors_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dons (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id INT UNSIGNED DEFAULT NULL,
    sponsor_id INT UNSIGNED DEFAULT NULL,
    donateur_id INT UNSIGNED DEFAULT NULL,
    montant DECIMAL(10,2) NOT NULL,
    message VARCHAR(500) DEFAULT NULL,
    status ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_dons_evenement (evenement_id),
    KEY idx_dons_sponsor (sponsor_id),
    KEY idx_dons_donateur (donateur_id),
    KEY idx_dons_status (status),
    CONSTRAINT chk_dons_montant CHECK (montant > 0),
    CONSTRAINT fk_dons_evenement FOREIGN KEY (evenement_id) REFERENCES evenements (id) ON DELETE SET NULL,
    CONSTRAINT fk_dons_sponsor FOREIGN KEY (sponsor_id) REFERENCES sponsors (id) ON DELETE SET NULL,
    CONSTRAINT fk_dons_donateur FOREIGN KEY (donateur_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inscriptions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inscriptions_event_user (evenement_id, user_id),
    KEY idx_inscriptions_user (user_id),
    CONSTRAINT fk_inscriptions_evenement FOREIGN KEY (evenement_id) REFERENCES evenements (id) ON DELETE CASCADE,
    CONSTRAINT fk_inscriptions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS paiements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    don_id INT UNSIGNED NOT NULL,
    provider VARCHAR(30) NOT NULL,
    payment_ref VARCHAR(100) NOT NULL,
    order_id VARCHAR(60) NOT NULL,
    amount_millimes INT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'TND',
    status ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
    raw_status VARCHAR(50) DEFAULT NULL,
    pay_url VARCHAR(500) NOT NULL,
    expires_at DATETIME NOT NULL,
    completed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_paiements_ref (provider, payment_ref),
    UNIQUE KEY uq_paiements_order (order_id),
    KEY idx_paiements_don (don_id),
    KEY idx_paiements_status (status),
    CONSTRAINT fk_paiements_don FOREIGN KEY (don_id) REFERENCES dons (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
