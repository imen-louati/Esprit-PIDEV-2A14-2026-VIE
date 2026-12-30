-- 1) Localisation des points de vente
ALTER TABLE point_vente
  ADD COLUMN adresse   VARCHAR(255)  NULL,
  ADD COLUMN latitude  DECIMAL(10,7) NULL,
  ADD COLUMN longitude DECIMAL(10,7) NULL;

-- 2) Stock par produit et par point de vente (table de liaison)
ALTER TABLE alim_point_vente
  ADD COLUMN stock INT UNSIGNED NOT NULL DEFAULT 0;

-- 3) Table des commandes
-- (adapte INT / INT UNSIGNED pour qu'ils soient identiques aux types de tes clés)
CREATE TABLE commande (
  id_commande   INT AUTO_INCREMENT PRIMARY KEY,
  id_patient    INT NOT NULL,
  id_alim       INT NOT NULL,
  id_pv         INT NOT NULL,
  quantite      INT NOT NULL DEFAULT 1,
  prix_unitaire DECIMAL(10,2) NULL,
  statut        ENUM('validee','annulee') NOT NULL DEFAULT 'validee',
  date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (id_patient),
  FOREIGN KEY (id_alim) REFERENCES alimentation(id_alim),
  FOREIGN KEY (id_pv)   REFERENCES point_vente(id_pv)
) ENGINE=InnoDB;

-- Données d'exemple (à adapter)
-- UPDATE point_vente SET adresse='Avenue Habib Bourguiba', latitude=36.8002, longitude=10.1858 WHERE id_pv=1;
-- UPDATE alim_point_vente SET stock=10;
