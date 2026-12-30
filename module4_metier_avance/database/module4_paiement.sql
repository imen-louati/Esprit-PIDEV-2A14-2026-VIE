USE BaseDeVie;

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
