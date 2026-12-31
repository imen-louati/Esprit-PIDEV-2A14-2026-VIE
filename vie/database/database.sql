CREATE DATABASE IF NOT EXISTS basaP CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE basaP;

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
    share_diagnostics TINYINT(1) DEFAULT NULL,
    share_messages TINYINT(1) DEFAULT NULL,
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

-- ---------------------------------------------------------------
-- Rendez-vous, diagnostics, mises à jour, messagerie et Google Agenda
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS appointments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    mode ENUM('presentiel','teleconsultation') NOT NULL DEFAULT 'presentiel',
    reason VARCHAR(255) NOT NULL,
    meeting_url VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','confirmed','declined','cancelled','done') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_appt_patient (patient_id, starts_at),
    KEY idx_appt_doctor (doctor_id, starts_at),
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS diagnostics (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    summary TEXT NOT NULL,
    cancer_type VARCHAR(100) DEFAULT NULL,
    stage VARCHAR(50) DEFAULT NULL,
    niveau_gravite TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1 Faible, 2 Modere, 3 Eleve, 4 Critique',
    symptomes_cles TEXT NULL,
    traitement_prescrit TEXT NULL,
    statut_evolution ENUM('initial','amelioration','stable','aggravation') NOT NULL DEFAULT 'initial',
    diagnostic_parent_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_diag_patient (patient_id, created_at),
    KEY idx_diag_doctor (doctor_id),
    CONSTRAINT fk_diag_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_diag_doctor FOREIGN KEY (doctor_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_diag_parent FOREIGN KEY (diagnostic_parent_id) REFERENCES diagnostics (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mise_a_jour (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_proche VARCHAR(50) NOT NULL,
    diagnostic_id INT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_maj_code (code_proche, created_at),
    KEY idx_maj_diag (diagnostic_id),
    CONSTRAINT fk_maj_code FOREIGN KEY (code_proche) REFERENCES users (share_code) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_maj_diag FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conversations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doctor_id INT UNSIGNED NOT NULL,
    participant_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    kind ENUM('patient','proche') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_message_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_conv_pair (doctor_id, participant_id),
    KEY idx_conv_participant (participant_id),
    KEY idx_conv_patient (patient_id),
    CONSTRAINT fk_conv_doctor FOREIGN KEY (doctor_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_conv_participant FOREIGN KEY (participant_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_conv_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_msg_conv (conversation_id, id),
    KEY idx_msg_unread (conversation_id, sender_id, read_at),
    CONSTRAINT fk_msg_conv FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Compte Google d'un utilisateur (jetons chiffrés AES-256-GCM)
CREATE TABLE IF NOT EXISTS google_accounts (
    user_id INT UNSIGNED NOT NULL,
    access_token_enc TEXT NOT NULL,
    refresh_token_enc TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    connected_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_gacc_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un événement Google par utilisateur et par rendez-vous (patient et médecin ont chacun leur agenda)
CREATE TABLE IF NOT EXISTS calendar_events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    appointment_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    google_event_id VARCHAR(255) DEFAULT NULL,
    sync_status ENUM('synced','error','removed') NOT NULL DEFAULT 'synced',
    last_error VARCHAR(255) DEFAULT NULL,
    synced_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_calev (appointment_id, user_id),
    KEY idx_calev_user (user_id),
    CONSTRAINT fk_calev_appt FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE,
    CONSTRAINT fk_calev_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Analyses du patient, rattachées à un diagnostic
CREATE TABLE IF NOT EXISTS diagnostic_analyses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    diagnostic_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    original_name VARCHAR(150) NOT NULL,
    stored_name VARCHAR(64) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_analyses_stored (stored_name),
    KEY idx_analyses_diagnostic (diagnostic_id, created_at),
    KEY idx_analyses_patient (patient_id),
    CONSTRAINT fk_analyses_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id) ON DELETE CASCADE,
    CONSTRAINT fk_analyses_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

-- ---------------------------------------------------------------
-- Module 6 : Blog, Réaction & Commentaire
-- ---------------------------------------------------------------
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

-- ---------------------------------------------------------------
-- Module 4 : Événements, Sponsors, Dons & Paiement
-- ---------------------------------------------------------------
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
