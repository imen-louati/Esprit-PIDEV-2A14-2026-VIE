-- ============================================================
-- IMPORT DES MODULES DE PW : Rendez-vous, Diagnostics, Mises à jour,
-- Messagerie, Google Agenda / visio.
-- Base cible : BaseDeVie (déjà installée avec users, blog, événements...).
-- Script RÉEXÉCUTABLE sans danger (rien n'est supprimé ni dupliqué).
-- À importer dans phpMyAdmin après avoir sélectionné la base BaseDeVie.
-- Faites une sauvegarde avant toute migration.
-- ============================================================
USE `BaseDeVie`;

-- 1. Colonnes de partage pour les proches (ajoutées seulement si absentes)
SET @c1 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'share_diagnostics');
SET @q1 = IF(@c1 = 0, 'ALTER TABLE `users` ADD COLUMN `share_diagnostics` TINYINT(1) DEFAULT NULL AFTER `share_documents`', 'SELECT 1');
PREPARE s1 FROM @q1; EXECUTE s1; DEALLOCATE PREPARE s1;
UPDATE `users` SET `share_diagnostics` = 0 WHERE `role` = 'proche' AND `share_diagnostics` IS NULL;

SET @c2 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'share_messages');
SET @q2 = IF(@c2 = 0, 'ALTER TABLE `users` ADD COLUMN `share_messages` TINYINT(1) DEFAULT NULL AFTER `share_diagnostics`', 'SELECT 1');
PREPARE s2 FROM @q2; EXECUTE s2; DEALLOCATE PREPARE s2;
UPDATE `users` SET `share_messages` = 0 WHERE `role` = 'proche' AND `share_messages` IS NULL;

-- 2. Tables (créées seulement si absentes)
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

-- 3. Lien de visioconférence des rendez-vous (si la table existait sans cette colonne)
SET @c3 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'meeting_url');
SET @q3 = IF(@c3 = 0, 'ALTER TABLE `appointments` ADD COLUMN `meeting_url` VARCHAR(255) DEFAULT NULL AFTER `reason`', 'SELECT 1');
PREPARE s3 FROM @q3; EXECUTE s3; DEALLOCATE PREPARE s3;

-- 4. Vérification
SHOW TABLES;
