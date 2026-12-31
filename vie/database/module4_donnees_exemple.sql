-- Données d'exemple facultatives du module 4 (centres, sponsors, événements, dons).
-- À importer UNE SEULE FOIS, après database.sql, sur une base neuve. Aucun utilisateur n'est créé.
USE BaseDeVie;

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
