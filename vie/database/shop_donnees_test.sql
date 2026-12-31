-- Données de test pour la boutique (produits, points de vente, prix, stock).
-- Prérequis : au moins un compte patient actif. Réexécutable sans doublons.
SET NAMES utf8mb4;
USE BaseDeVie;

DROP TEMPORARY TABLE IF EXISTS tmp_pv, tmp_offre;

CREATE TEMPORARY TABLE tmp_pv (nom VARCHAR(150), ville VARCHAR(100), adresse VARCHAR(255),
    latitude DECIMAL(10,7), longitude DECIMAL(10,7)) DEFAULT CHARSET=utf8mb4;
INSERT INTO tmp_pv VALUES
    ('Bio Santé (test)', 'Tunis', 'Avenue Habib Bourguiba', 36.8000000, 10.1850000),
    ('Nutri Market (test)', 'Sousse', 'Route de la Corniche', 35.8350000, 10.6380000),
    ('Épicerie Vitalité (test)', 'Sfax', 'Avenue Hédi Chaker', 34.7400000, 10.7600000);

CREATE TEMPORARY TABLE tmp_offre (regime VARCHAR(255), pv VARCHAR(150), prix DECIMAL(10,3),
    stock INT UNSIGNED) DEFAULT CHARSET=utf8mb4;
INSERT INTO tmp_offre VALUES
    ('Soupe de légumes mixés', 'Bio Santé (test)', 6.500, 20),
    ('Soupe de légumes mixés', 'Nutri Market (test)', 5.900, 15),
    ('Yaourt nature riche en protéines', 'Bio Santé (test)', 2.200, 50),
    ('Compote de pommes sans sucre ajouté', 'Nutri Market (test)', 3.800, 30),
    ('Flocons d''avoine complets', 'Épicerie Vitalité (test)', 7.400, 25),
    ('Huile d''olive extra vierge 500 ml', 'Épicerie Vitalité (test)', 14.900, 10),
    ('Boisson hyperprotéinée vanille', 'Bio Santé (test)', 9.750, 2),
    ('Purée de carottes', 'Nutri Market (test)', 4.300, 0);

INSERT INTO point_vente (nom, ville, adresse, latitude, longitude)
SELECT t.* FROM tmp_pv t
WHERE NOT EXISTS (SELECT 1 FROM point_vente p WHERE p.nom = t.nom AND p.ville = t.ville);

INSERT INTO alimentation (id_patient, regime)
SELECT u.id, r.regime
FROM users u CROSS JOIN (SELECT DISTINCT regime FROM tmp_offre) r
WHERE u.role = 'patient' AND u.status = 'active'
  AND NOT EXISTS (SELECT 1 FROM alimentation a WHERE a.id_patient = u.id AND a.regime = r.regime);

INSERT IGNORE INTO alim_point_vente (id_alim, id_pv, prix, stock)
SELECT a.id_alim, p.id_pv, o.prix, o.stock
FROM tmp_offre o
JOIN alimentation a ON a.regime = o.regime
JOIN users u ON u.id = a.id_patient AND u.role = 'patient' AND u.status = 'active'
JOIN point_vente p ON p.nom = o.pv;

DROP TEMPORARY TABLE tmp_pv, tmp_offre;

-- Vérification (0 ligne = aucun patient actif)
SELECT u.email, a.regime, p.nom, v.prix, v.stock
FROM alim_point_vente v
JOIN alimentation a ON a.id_alim = v.id_alim
JOIN users u ON u.id = a.id_patient
JOIN point_vente p ON p.id_pv = v.id_pv
WHERE p.nom LIKE '%(test)'
ORDER BY u.email, a.regime;
