CREATE DATABASE IF NOT EXISTS modulos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE modulos;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    role ENUM('patient','proche','medecin','admin') NOT NULL,
    status ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',

    birth_date DATE DEFAULT NULL,
    share_code VARCHAR(50) DEFAULT NULL,
    cancer_type VARCHAR(100) DEFAULT NULL,
    stage VARCHAR(50) DEFAULT NULL,
    progress TEXT DEFAULT NULL,

    speciality VARCHAR(100) DEFAULT NULL,
    license_number VARCHAR(100) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,

    patient_id INT UNSIGNED DEFAULT NULL,
    relationship VARCHAR(50) DEFAULT NULL,
    share_appointments TINYINT(1) DEFAULT NULL,
    share_medications TINYINT(1) DEFAULT NULL,
    share_documents TINYINT(1) DEFAULT NULL,
    access_expires_at DATE DEFAULT NULL,
    access_revoked_at DATETIME DEFAULT NULL,

    last_login_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_share_code (share_code),
    UNIQUE KEY uq_users_license_number (license_number),
    KEY idx_users_role_status (role, status),
    KEY idx_users_patient (patient_id),
    KEY idx_users_created (created_at),
    CONSTRAINT fk_users_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token (token_hash),
    KEY idx_password_resets_user (user_id),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

-- =====================================================================
-- DONNÉES D'EXEMPLE (centres, sponsors, événements, dons)
-- À importer UNE SEULE FOIS sur une base neuve. Aucun utilisateur n'est créé :
-- le premier compte inscrit devient administrateur. Supprimer cette section
-- pour obtenir une base vide.
-- =====================================================================

INSERT INTO centres (id, nom, ville) VALUES
    (1, 'Institut Salah Azaiez', 'Tunis'),
    (2, 'Hôpital Farhat Hached', 'Sousse'),
    (3, 'CHU Habib Bourguiba', 'Sfax'),
    (4, 'Centre de dépistage de l''Ariana', 'Ariana');

INSERT IGNORE INTO sponsors (nom, description, website, email, status) VALUES
    ('Pharma Tunisie', 'Laboratoire partenaire des actions de dépistage.', 'https://example.com/pharma-tunisie', 'contact@pharma-tunisie.example', 'active'),
    ('Banque Solidarité', 'Soutien financier aux campagnes de sensibilisation.', 'https://example.com/banque-solidarite', 'mecenat@banque-solidarite.example', 'active'),
    ('Clinique El Amal', 'Mise à disposition de médecins et de locaux.', NULL, 'direction@el-amal.example', 'active');

INSERT INTO evenements (id, titre, type, description, event_date, lieu, centre_id, goal_amount, capacite, status) VALUES
    (1, 'Journée de dépistage du cancer du sein', 'depistage', 'Consultations gratuites et mammographies de dépistage avec une équipe de radiologues volontaires.', DATE_ADD(NOW(), INTERVAL 10 DAY), 'Institut Salah Azaiez, Tunis', 1, 5000.00, 120, 'published'),
    (2, 'Conférence : vivre avec un cancer au quotidien', 'conference', 'Témoignages de patients et conseils de médecins, nutritionnistes et psychologues.', DATE_ADD(NOW(), INTERVAL 21 DAY), 'Palais des congrès, Sousse', 2, NULL, 200, 'published'),
    (3, 'Collecte de fonds : marche solidaire', 'collecte', 'Marche de 5 km ouverte à tous. Les fonds financent le transport des patients vers leurs séances.', DATE_ADD(NOW(), INTERVAL 35 DAY), 'Corniche de La Marsa', NULL, 8000.00, NULL, 'published'),
    (4, 'Atelier de sensibilisation pour les proches', 'sensibilisation', 'Comment accompagner un proche malade : écoute, démarches et soutien.', DATE_SUB(NOW(), INTERVAL 20 DAY), 'En ligne', NULL, NULL, 30, 'published'),
    (5, 'Proposition : café-rencontre entre patients', 'autre', 'Une rencontre conviviale mensuelle pour échanger entre patients.', DATE_ADD(NOW(), INTERVAL 45 DAY), 'Café du Lac, Tunis', NULL, NULL, 25, 'pending');

INSERT INTO dons (evenement_id, sponsor_id, montant, message, status, confirmed_at)
SELECT 1, s.id, 2500.00, 'Soutien au dépistage', 'confirmed', NOW() FROM sponsors s WHERE s.nom = 'Pharma Tunisie'
UNION ALL
SELECT 1, s.id, 1000.00, NULL, 'confirmed', NOW() FROM sponsors s WHERE s.nom = 'Banque Solidarité'
UNION ALL
SELECT 3, s.id, 1500.00, 'Pour la marche solidaire', 'confirmed', NOW() FROM sponsors s WHERE s.nom = 'Banque Solidarité'
UNION ALL
SELECT 2, s.id, 800.00, NULL, 'confirmed', NOW() FROM sponsors s WHERE s.nom = 'Clinique El Amal';
