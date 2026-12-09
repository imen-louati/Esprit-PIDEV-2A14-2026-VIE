USE projetv;

ALTER TABLE users
    ADD COLUMN share_messages TINYINT(1) DEFAULT NULL AFTER share_diagnostics;
UPDATE users SET share_messages = 0 WHERE role = 'proche';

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
