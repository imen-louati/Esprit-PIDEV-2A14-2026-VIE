CREATE DATABASE IF NOT EXISTS projetV CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE projetV;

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
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_diag_patient (patient_id, created_at),
    KEY idx_diag_doctor (doctor_id),
    CONSTRAINT fk_diag_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_diag_doctor FOREIGN KEY (doctor_id) REFERENCES users (id) ON DELETE CASCADE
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
