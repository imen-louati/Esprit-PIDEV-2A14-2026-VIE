-- Évolution du module 4 : places limitées + inscriptions aux événements.
-- À importer UNE FOIS sur une base BaseDeVie existante (MariaDB / XAMPP).
-- Sur MySQL 8 (qui ne connaît pas « ADD COLUMN IF NOT EXISTS »), retirer « IF NOT EXISTS » de la ligne ALTER.
USE BaseDeVie;

ALTER TABLE evenements ADD COLUMN IF NOT EXISTS capacite INT UNSIGNED DEFAULT NULL AFTER goal_amount;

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
