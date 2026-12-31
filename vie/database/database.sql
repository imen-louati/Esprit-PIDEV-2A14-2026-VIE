CREATE DATABASE IF NOT EXISTS basedevie CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE BaseDeVie;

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

-- ---------------------------------------------------------------
-- Module Rendez-vous / Diagnostics / Mises à jour / Messagerie / Google Agenda
-- ---------------------------------------------------------------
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
    niveau_gravite TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1 Faible, 2 Modere, 3 Eleve, 4 Critique',
    symptomes_cles TEXT NULL,
    traitement_prescrit TEXT NULL,
    statut_evolution ENUM('initial','amelioration','stable','aggravation') NOT NULL DEFAULT 'initial',
    diagnostic_parent_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_diag_patient (patient_id, created_at),
    KEY idx_diag_doctor (doctor_id),
    CONSTRAINT fk_diag_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_diag_doctor FOREIGN KEY (doctor_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_diag_parent FOREIGN KEY (diagnostic_parent_id) REFERENCES diagnostics (id) ON DELETE SET NULL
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

-- Analyses du patient, rattachées à un diagnostic
CREATE TABLE IF NOT EXISTS diagnostic_analyses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    diagnostic_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    original_name VARCHAR(150) NOT NULL,
    stored_name VARCHAR(64) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_analyses_stored (stored_name),
    KEY idx_analyses_diagnostic (diagnostic_id, created_at),
    KEY idx_analyses_patient (patient_id),
    CONSTRAINT fk_analyses_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id) ON DELETE CASCADE,
    CONSTRAINT fk_analyses_patient FOREIGN KEY (patient_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Module Alimentation / Points de vente / Commandes
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS alimentation (
    id_alim INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_patient INT UNSIGNED NOT NULL,
    regime VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_alim),
    KEY idx_alimentation_patient (id_patient),
    CONSTRAINT fk_alimentation_patient FOREIGN KEY (id_patient) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS point_vente (
    id_pv INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    adresse VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,
    PRIMARY KEY (id_pv),
    KEY idx_point_vente_ville (ville)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS alim_point_vente (
    id_alim INT UNSIGNED NOT NULL,
    id_pv INT UNSIGNED NOT NULL,
    prix DECIMAL(10,3) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id_alim, id_pv),
    KEY idx_apv_pv (id_pv),
    CONSTRAINT fk_apv_alim FOREIGN KEY (id_alim) REFERENCES alimentation (id_alim) ON DELETE CASCADE,
    CONSTRAINT fk_apv_pv FOREIGN KEY (id_pv) REFERENCES point_vente (id_pv) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pas de clés étrangères sur id_alim / id_pv : l'historique des commandes reste
-- intact même si un produit ou un point de vente est supprimé plus tard.
-- Les commandes d'un patient disparaissent avec son compte.
CREATE TABLE IF NOT EXISTS commande (
    id_commande INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_patient INT UNSIGNED NOT NULL,
    id_alim INT UNSIGNED NOT NULL,
    id_pv INT UNSIGNED NOT NULL,
    quantite INT UNSIGNED NOT NULL DEFAULT 1,
    prix_unitaire DECIMAL(10,3) DEFAULT NULL,
    statut ENUM('validee','annulee') NOT NULL DEFAULT 'validee',
    date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_commande),
    KEY idx_commande_patient (id_patient),
    KEY idx_commande_alim_pv (id_alim, id_pv),
    CONSTRAINT fk_commande_patient FOREIGN KEY (id_patient) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Module 6 : Blog, Réaction & Commentaire
-- ---------------------------------------------------------------
-- Un blog = une expérience publiée par un utilisateur.
-- statut : 'en_attente' = envoyé, pas encore visible ; 'publie' = accepté par l'administrateur ;
--          'refuse' = décliné par l'administrateur (raison_refus facultatif).
CREATE TABLE IF NOT EXISTS blog (
    id_blog INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre VARCHAR(200) NOT NULL,
    contenu TEXT NOT NULL,
    statut ENUM('en_attente','publie','refuse') NOT NULL DEFAULT 'en_attente',
    raison_refus VARCHAR(255) NULL,
    id_auteur INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id_blog),
    KEY idx_blog_auteur (id_auteur),
    KEY idx_blog_statut_date (statut, created_at),
    CONSTRAINT fk_blog_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Une réaction = un geste de soutien sous un blog.
-- La clé unique impose : 1 réaction par utilisateur et par blog.
CREATE TABLE IF NOT EXISTS reaction (
    id_reaction INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    id_auteur INT UNSIGNED NOT NULL,
    type ENUM('like','love','courage','soutien') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_reaction),
    UNIQUE KEY uq_reaction_blog_auteur (id_blog, id_auteur),
    KEY idx_reaction_auteur (id_auteur),
    CONSTRAINT fk_reaction_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE,
    CONSTRAINT fk_reaction_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un commentaire = une réponse écrite sous un blog publié (comme sous une publication Facebook).
CREATE TABLE IF NOT EXISTS commentaire (
    id_commentaire INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    id_auteur INT UNSIGNED NOT NULL,
    contenu VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id_commentaire),
    KEY idx_commentaire_blog (id_blog, created_at),
    KEY idx_commentaire_auteur (id_auteur, created_at),
    CONSTRAINT fk_commentaire_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE,
    CONSTRAINT fk_commentaire_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Module 4 : Événements, Sponsors, Dons & Paiement
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS centres (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS evenements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre VARCHAR(150) NOT NULL,
    type ENUM('sensibilisation','depistage','conference','collecte','autre') NOT NULL DEFAULT 'sensibilisation',
    description TEXT NOT NULL,
    event_date DATETIME NOT NULL,
    lieu VARCHAR(150) NOT NULL,
    centre_id INT UNSIGNED DEFAULT NULL,
    goal_amount DECIMAL(10,2) DEFAULT NULL,
    capacite INT UNSIGNED DEFAULT NULL,
    status ENUM('pending','published','rejected','cancelled') NOT NULL DEFAULT 'pending',
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_evenements_status_date (status, event_date),
    KEY idx_evenements_creator (created_by),
    CONSTRAINT fk_evenements_centre FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE SET NULL,
    CONSTRAINT fk_evenements_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sponsors (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    description VARCHAR(500) DEFAULT NULL,
    website VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sponsors_nom (nom),
    KEY idx_sponsors_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dons (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id INT UNSIGNED DEFAULT NULL,
    sponsor_id INT UNSIGNED DEFAULT NULL,
    donateur_id INT UNSIGNED DEFAULT NULL,
    montant DECIMAL(10,2) NOT NULL,
    message VARCHAR(500) DEFAULT NULL,
    status ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_dons_evenement (evenement_id),
    KEY idx_dons_sponsor (sponsor_id),
    KEY idx_dons_donateur (donateur_id),
    KEY idx_dons_status (status),
    CONSTRAINT chk_dons_montant CHECK (montant > 0),
    CONSTRAINT fk_dons_evenement FOREIGN KEY (evenement_id) REFERENCES evenements (id) ON DELETE SET NULL,
    CONSTRAINT fk_dons_sponsor FOREIGN KEY (sponsor_id) REFERENCES sponsors (id) ON DELETE SET NULL,
    CONSTRAINT fk_dons_donateur FOREIGN KEY (donateur_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

-- ---------------------------------------------------------------
-- Module 6 : métiers IA (traduction, résumé, détection du besoin de soutien)
-- ---------------------------------------------------------------
-- Cache des traductions : un blog n'est traduit qu'une fois par langue (économie de quota DeepL / Google).
-- hash_source = SHA-256 du titre + contenu d'origine ; s'il change (blog modifié), la traduction est refaite.
CREATE TABLE IF NOT EXISTS blog_traduction (
    id_traduction INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    langue CHAR(2) NOT NULL,
    langue_source CHAR(2) NULL,
    titre VARCHAR(600) NOT NULL,
    contenu TEXT NOT NULL,
    hash_source CHAR(64) NOT NULL,
    fournisseur VARCHAR(20) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_traduction),
    UNIQUE KEY uq_traduction_blog_langue (id_blog, langue),
    CONSTRAINT fk_traduction_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cache des résumés IA : un blog n'est résumé qu'une fois par langue (économie de quota Gemini / Claude).
CREATE TABLE IF NOT EXISTS blog_resume (
    id_resume INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_blog INT UNSIGNED NOT NULL,
    langue CHAR(2) NOT NULL,
    resume TEXT NOT NULL,
    points TEXT NULL,
    fournisseur VARCHAR(20) NOT NULL,
    hash_source CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_resume),
    UNIQUE KEY uq_resume_blog_langue (id_blog, langue),
    CONSTRAINT fk_resume_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Une ligne par commentaire ou blog analysé (type). Pour un texte « faible », seuls le score et le niveau sont gardés
-- (ni émotions, ni citations) : on ne conserve pas de données sensibles inutiles.
-- niveau NULL + analyse_ok = 0 : l'analyse a échoué, le texte est à relancer.
-- id_commentaire / id_blog devient NULL si le texte est supprimé : l'équipe garde la trace du signalement, pas le texte.
CREATE TABLE IF NOT EXISTS signalement (
    id_signalement INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('commentaire','blog') NOT NULL DEFAULT 'commentaire',
    id_commentaire INT UNSIGNED NULL,
    id_blog INT UNSIGNED NULL,
    id_auteur INT UNSIGNED NOT NULL,
    analyse_ok TINYINT(1) NOT NULL DEFAULT 1,
    score TINYINT UNSIGNED NULL,
    niveau ENUM('faible','moyen','eleve','urgent') NULL,
    confiance TINYINT UNSIGNED NULL,
    emotions TEXT NULL,
    expressions TEXT NULL,
    detail TEXT NULL,
    source VARCHAR(20) NULL,
    hash_contenu CHAR(64) NOT NULL,
    contenu_modifie TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('nouveau','en_cours','traite','sans_suite') NOT NULL DEFAULT 'nouveau',
    id_moderateur INT UNSIGNED NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,

    PRIMARY KEY (id_signalement),
    UNIQUE KEY uq_signalement_commentaire (id_commentaire),
    UNIQUE KEY uq_signalement_blog (id_blog),
    KEY idx_signalement_file (statut, score),
    KEY idx_signalement_auteur (id_auteur, created_at),
    CONSTRAINT fk_signalement_commentaire FOREIGN KEY (id_commentaire) REFERENCES commentaire (id_commentaire) ON DELETE SET NULL,
    CONSTRAINT fk_signalement_blog FOREIGN KEY (id_blog) REFERENCES blog (id_blog) ON DELETE SET NULL,
    CONSTRAINT fk_signalement_auteur FOREIGN KEY (id_auteur) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_signalement_moderateur FOREIGN KEY (id_moderateur) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Médecins autorisés par l'administrateur à lire les signalements (« professionnels habilités »).
CREATE TABLE IF NOT EXISTS habilitation_signalement (
    id_user INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,

    PRIMARY KEY (id_user),
    CONSTRAINT fk_habilitation_user FOREIGN KEY (id_user) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------
-- Module 3 : Articles et catégories
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorie (
  id_cat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS article (
  id_art INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_cat INT UNSIGNED NOT NULL,
  id_auteur INT UNSIGNED NULL,
  titre VARCHAR(200) NOT NULL,
  contenu TEXT NOT NULL,
  vues INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_cat) REFERENCES categorie(id_cat) ON DELETE RESTRICT,
  FOREIGN KEY (id_auteur) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO categorie (nom) VALUES ('Sein'),('Poumon'),('Leucémie');

-- ---------------------------------------------------------------
-- Module 5 : Centres, équipements, réservations et avis
-- (table `centre`, distincte de `centres` utilisée par les événements du module 4)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS centre (
  id_centre INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE,
  ville VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS equipement (
  id_equip INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_centre INT UNSIGNED NOT NULL,
  nom VARCHAR(100) NOT NULL,
  etat ENUM('disponible','en panne','maintenance') NOT NULL DEFAULT 'disponible',
  FOREIGN KEY (id_centre) REFERENCES centre(id_centre) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reservation (
  id_res INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_equip INT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  date_res DATE NOT NULL,
  UNIQUE KEY uq_res (id_equip, date_res),
  FOREIGN KEY (id_equip) REFERENCES equipement(id_equip) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS avis (
  id_avis INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_centre INT UNSIGNED NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  note TINYINT UNSIGNED NOT NULL,
  commentaire VARCHAR(500) NOT NULL,
  UNIQUE KEY uq_avis (id_centre, id_user),
  FOREIGN KEY (id_centre) REFERENCES centre(id_centre) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ===== Données de test de la boutique =====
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
