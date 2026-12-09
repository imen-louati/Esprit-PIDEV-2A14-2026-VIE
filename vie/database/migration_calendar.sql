USE projetv;

-- Lien de visioconférence (Jitsi) pour les téléconsultations
ALTER TABLE appointments
    ADD COLUMN meeting_url VARCHAR(255) DEFAULT NULL AFTER reason;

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
