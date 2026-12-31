-- Articles de démonstration (contenu général, à faire valider par un médecin). Réexécutable sans doublons.
SET NAMES utf8mb4;
USE BaseDeVie;

INSERT IGNORE INTO categorie (nom) VALUES ('Sein'),('Poumon'),('Leucémie');

DROP TEMPORARY TABLE IF EXISTS tmp_art;
CREATE TEMPORARY TABLE tmp_art (cat VARCHAR(100), titre VARCHAR(200), contenu TEXT) DEFAULT CHARSET=utf8mb4;
INSERT INTO tmp_art VALUES
('Sein', 'Cancer du sein : les signes à surveiller',
 'Une boule dans le sein ou sous l''aisselle, une modification de la peau ou du mamelon, ou un écoulement inhabituel doivent amener à consulter. Ces signes ne signifient pas forcément un cancer : seul un médecin peut le vérifier.'),
('Sein', 'Dépistage du cancer du sein : pourquoi en parler',
 'Le dépistage permet de repérer certaines tumeurs avant l''apparition de symptômes. La mammographie est l''examen principal. L''âge et la fréquence conseillés dépendent de votre situation et des recommandations locales : demandez à votre médecin.'),
('Poumon', 'Tabac et cancer du poumon',
 'Le tabac est le principal facteur de risque du cancer du poumon. Arrêter de fumer réduit ce risque, quel que soit l''âge. Un médecin ou un pharmacien peut vous accompagner dans l''arrêt.'),
('Poumon', 'Toux persistante : quand consulter ?',
 'Une toux qui dure plus de trois semaines, un essoufflement, une douleur dans la poitrine ou une perte de poids inexpliquée justifient une consultation. Des crachats contenant du sang demandent un avis médical rapide.'),
('Leucémie', 'Comprendre la leucémie',
 'La leucémie est un cancer des cellules qui fabriquent le sang, dans la moelle osseuse. Il en existe plusieurs types, aigus ou chroniques, dont les traitements diffèrent.'),
('Leucémie', 'Leucémie et risque d''infection',
 'La maladie et certains traitements affaiblissent les défenses de l''organisme. Se laver souvent les mains est important. En cas de fièvre pendant un traitement, contactez immédiatement l''équipe soignante.');

INSERT INTO article (id_cat, id_auteur, titre, contenu)
SELECT c.id_cat,
       (SELECT id FROM users WHERE role IN ('medecin','admin') ORDER BY id LIMIT 1),
       t.titre, t.contenu
FROM tmp_art t
JOIN categorie c ON c.nom = t.cat
WHERE NOT EXISTS (SELECT 1 FROM article a WHERE a.titre = t.titre);

DROP TEMPORARY TABLE tmp_art;
SELECT COUNT(*) AS total_articles FROM article;
