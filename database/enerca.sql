-- ============================================================
-- ENERCA — Base de données du site officiel
-- Moteur : MySQL 8+ / InnoDB / utf8mb4
-- ============================================================

-- IMPORTANT : force l'encodage de la session AVANT toute donnée
-- accentuée ci-dessous. Sans cette ligne, certains clients MySQL
-- importent le fichier avec un charset par défaut (souvent latin1),
-- ce qui corrompt les caractères accentués français (double encodage).
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS enerca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE enerca;

-- ------------------------------------------------------------
-- UTILISATEURS BACK-OFFICE (administrateurs / rédacteurs)
-- ------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,       -- password_hash()
    role ENUM('super_admin','admin','redacteur') NOT NULL DEFAULT 'redacteur',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    derniere_connexion DATETIME NULL,
    tentatives_echouees INT NOT NULL DEFAULT 0,
    verrouille_jusqua DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CLIENTS (abonnés ENERCA — espace client)
-- ------------------------------------------------------------
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_client VARCHAR(30) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NULL,
    telephone VARCHAR(30) NULL,
    quartier VARCHAR(100) NULL,
    ville VARCHAR(100) DEFAULT 'Bangui',
    adresse TEXT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,       -- password_hash()
    solde DECIMAL(12,2) NOT NULL DEFAULT 0,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    derniere_connexion DATETIME NULL,
    tentatives_echouees INT NOT NULL DEFAULT 0,
    verrouille_jusqua DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- INFRASTRUCTURES (sites physiques : Boali, Sakaï, Danzi, Bangui...)
-- ------------------------------------------------------------
CREATE TABLE infrastructures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    type ENUM('hydroelectrique','solaire','solaire_stockage','thermique','reseau','autre') NOT NULL,
    puissance_mw DECIMAL(8,2) NULL,           -- NULL = à confirmer
    puissance_libelle VARCHAR(50) NULL,       -- ex: "15 MWc", "à confirmer"
    latitude DECIMAL(10,6) NULL,
    longitude DECIMAL(10,6) NULL,
    localisation VARCHAR(150) NULL,
    description TEXT NULL,
    statut ENUM('en_service','en_construction','en_projet','a_confirmer') NOT NULL DEFAULT 'a_confirmer',
    date_mise_en_service DATE NULL,
    photo_principale VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CENTRALES (unités de production rattachées à une infrastructure)
-- Permet par ex. de distinguer Boali I / Boali II / Boali II Bis
-- ------------------------------------------------------------
CREATE TABLE centrales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    infrastructure_id INT NOT NULL,
    nom VARCHAR(150) NOT NULL,
    type_production ENUM('hydroelectrique','solaire','thermique') NOT NULL,
    puissance_mw DECIMAL(8,2) NULL,
    annee_mise_en_service YEAR NULL,
    description TEXT NULL,
    FOREIGN KEY (infrastructure_id) REFERENCES infrastructures(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PARTENAIRES
-- ------------------------------------------------------------
CREATE TABLE partenaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    pays VARCHAR(100) NULL,
    logo VARCHAR(255) NULL,
    domaine_cooperation TEXT NULL,
    description TEXT NULL,
    site_web VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PROJETS
-- ------------------------------------------------------------
CREATE TABLE projets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    categorie ENUM('en_service','en_developpement','futur') NOT NULL,
    infrastructure_id INT NULL,
    partenaire_id INT NULL,
    description TEXT NULL,
    puissance_objectif VARCHAR(50) NULL,
    date_debut DATE NULL,
    date_fin_prevue DATE NULL,
    statut_libelle VARCHAR(100) NULL,         -- ex: "sous réserve de validation"
    photo_principale VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (infrastructure_id) REFERENCES infrastructures(id) ON DELETE SET NULL,
    FOREIGN KEY (partenaire_id) REFERENCES partenaires(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Table de liaison si un projet a plusieurs partenaires
CREATE TABLE projets_partenaires (
    projet_id INT NOT NULL,
    partenaire_id INT NOT NULL,
    PRIMARY KEY (projet_id, partenaire_id),
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE,
    FOREIGN KEY (partenaire_id) REFERENCES partenaires(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ÉVÉNEMENTS DE LA TIMELINE HISTORIQUE
-- ------------------------------------------------------------
CREATE TABLE evenements_histoire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_evenement VARCHAR(30) NOT NULL,      -- texte libre : "1955", "25 octobre 1967"
    annee_tri INT NOT NULL,                   -- entier pour le tri chronologique
    titre VARCHAR(200) NOT NULL,
    description TEXT NULL,
    localisation VARCHAR(150) NULL,
    puissance VARCHAR(50) NULL,
    partenaire VARCHAR(150) NULL,
    financement VARCHAR(150) NULL,
    photo_principale VARCHAR(255) NULL,
    a_confirmer TINYINT(1) NOT NULL DEFAULT 0,
    ordre INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ACTUALITÉS
-- ------------------------------------------------------------
CREATE TABLE actualites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    categorie ENUM('Projets','Production','Clients','Partenariats','Evenements','Institutionnel') NOT NULL,
    resume VARCHAR(400) NULL,
    contenu LONGTEXT NULL,
    image_principale VARCHAR(255) NULL,
    auteur_id INT NULL,
    publie TINYINT(1) NOT NULL DEFAULT 0,
    date_publication DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (auteur_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- DOCUMENTS (bibliothèque numérique)
-- ------------------------------------------------------------
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    categorie ENUM('rapport_annuel','tarifs','conditions_abonnement','procedure_branchement',
                    'appel_offres','communique','rapport_projet','reglementaire') NOT NULL,
    fichier VARCHAR(255) NOT NULL,
    taille_ko INT NULL,
    description TEXT NULL,
    date_publication DATE NULL,
    telechargements INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- MÉDIAS (photos / vidéos)
-- ------------------------------------------------------------
CREATE TABLE medias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('photo','video') NOT NULL,
    album VARCHAR(100) NOT NULL,              -- Boali, Sakaï 1, Danzi, Sakaï 2, Bangui, Équipes
    titre VARCHAR(200) NULL,
    fichier VARCHAR(255) NOT NULL,
    miniature VARCHAR(255) NULL,
    legende VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- FACTURES
-- ------------------------------------------------------------
CREATE TABLE factures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    numero_facture VARCHAR(40) NOT NULL UNIQUE,
    periode VARCHAR(20) NOT NULL,              -- ex: "2026-07"
    montant DECIMAL(12,2) NOT NULL,
    consommation_kwh DECIMAL(10,2) NULL,
    statut ENUM('payee','impayee','en_retard') NOT NULL DEFAULT 'impayee',
    date_emission DATE NOT NULL,
    date_echeance DATE NOT NULL,
    fichier_pdf VARCHAR(255) NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PAIEMENTS
-- ------------------------------------------------------------
CREATE TABLE paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    facture_id INT NULL,
    montant DECIMAL(12,2) NOT NULL,
    moyen_paiement ENUM('mobile_money','carte','especes_agence','virement') NOT NULL,
    reference_transaction VARCHAR(100) NULL,
    statut ENUM('en_attente','valide','echoue') NOT NULL DEFAULT 'en_attente',
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (facture_id) REFERENCES factures(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CONSOMMATIONS (historique mensuel par client)
-- ------------------------------------------------------------
CREATE TABLE consommations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    periode VARCHAR(20) NOT NULL,              -- ex: "2026-07"
    consommation_kwh DECIMAL(10,2) NOT NULL,
    releve_precedent DECIMAL(10,2) NULL,
    releve_actuel DECIMAL(10,2) NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_client_periode (client_id, periode)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TICKETS DE PANNE
-- ------------------------------------------------------------
CREATE TABLE tickets_panne (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_ticket VARCHAR(30) NOT NULL UNIQUE,     -- #ENERCA-2026-XXXX
    client_id INT NULL,                            -- NULL si signalement anonyme
    nom_declarant VARCHAR(150) NOT NULL,
    numero_client_saisi VARCHAR(30) NULL,
    quartier VARCHAR(100) NOT NULL,
    type_panne ENUM('coupure_generale','coupure_partielle','baisse_tension',
                     'compteur','cable_endommage','poteau_endommage','autre') NOT NULL,
    description TEXT NOT NULL,
    photo VARCHAR(255) NULL,
    statut ENUM('recu','intervention_programmee','technicien_envoye','resolu') NOT NULL DEFAULT 'recu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Historique des changements de statut d'un ticket (traçabilité)
CREATE TABLE tickets_panne_historique (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    statut ENUM('recu','intervention_programmee','technicien_envoye','resolu') NOT NULL,
    commentaire VARCHAR(255) NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets_panne(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- NOTIFICATIONS (client + admin)
-- ------------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NULL,
    user_id INT NULL,
    titre VARCHAR(200) NOT NULL,
    message TEXT NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- DONNÉES DE PRODUCTION (tableau de bord énergétique)
-- Champs volontairement nullable : n'afficher que si renseigné
-- ------------------------------------------------------------
CREATE TABLE donnees_production (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_mesure DATE NOT NULL,
    production_hydraulique_mw DECIMAL(8,2) NULL,
    production_solaire_mw DECIMAL(8,2) NULL,
    production_thermique_mw DECIMAL(8,2) NULL,
    puissance_disponible_mw DECIMAL(8,2) NULL,
    est_donnee_demo TINYINT(1) NOT NULL DEFAULT 1,  -- 1 = démonstration, 0 = donnée officielle réelle
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_date_mesure (date_mesure)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- MESSAGES DE CONTACT
-- ------------------------------------------------------------
CREATE TABLE messages_contact (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(30) NULL,
    categorie ENUM('question_generale','panne','branchement','facturation','reclamation','partenariat') NOT NULL,
    sujet VARCHAR(200) NULL,
    message TEXT NOT NULL,
    traite TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- DONNÉES DE RÉFÉRENCE
-- Chronologie et infrastructures issues du cahier des charges.
-- ⚠️ À FAIRE VALIDER PAR L'ENERCA AVANT TOUTE MISE EN LIGNE OFFICIELLE.
-- Les champs marqués a_confirmer = 1 ne sont pas des données confirmées.
-- ============================================================

INSERT INTO evenements_histoire
    (date_evenement, annee_tri, titre, description, localisation, puissance, a_confirmer, ordre) VALUES
('Années 1940', 1940, 'Premiers développements de l’électricité à Bangui',
 'Premiers développements de l’électricité dans la capitale.', 'Bangui', NULL, 1, 10),
('1955', 1955, 'BOALI I',
 'Développement de l’hydroélectricité sur le site de Boali.', 'Boali', 'À confirmer', 1, 20),
('25 octobre 1967', 1967, 'Création de l’ENERCA',
 'Création de l’Énergie Centrafricaine.', 'République centrafricaine', NULL, 0, 30),
('1976', 1976, 'BOALI II',
 'Renforcement de la production hydroélectrique.', 'Boali', 'À confirmer', 1, 40),
('Années 1990', 1990, 'Réhabilitations progressives',
 'Renforcement et réhabilitation progressive des infrastructures.', 'RCA', NULL, 1, 50),
('À partir des années 2000', 2000, 'Réformes du secteur électrique',
 'Réformes et modernisation progressive du secteur électrique.', 'RCA', NULL, 1, 60),
('2021', 2021, 'BOALI II BIS',
 'Renforcement du complexe hydroélectrique.', 'Boali', 'À confirmer', 1, 70),
('2021', 2021, 'Centrale thermique de Bangui',
 'Capacité complémentaire de 10 MW.', 'Bangui', '10 MW', 1, 71),
('2023', 2023, 'SAKAÏ 1',
 'Centrale solaire de 15 MWc, réalisée dans le cadre de la coopération sino-centrafricaine.', 'Sakaï', '15 MWc', 1, 80),
('2023', 2023, 'DANZI',
 'Centrale solaire photovoltaïque avec stockage par batteries.', 'Danzi', '≈25 MWc / ≈30 MWh stockage', 1, 81),
('2023-2025', 2024, 'Modernisation du réseau',
 'SCADA, compteurs à prépaiement, digitalisation, amélioration de l’accès à l’électricité.', 'RCA', NULL, 1, 90),
('2025-2026', 2026, 'SAKAÏ 2',
 'Projet solaire majeur — objectif annoncé de 60 MW, première tranche de 15 MW présentée comme mise en service en 2026, sous réserve de validation officielle.',
 'Sakaï', '60 MW (objectif) / 15 MW (1ère tranche)', 1, 100);

INSERT INTO infrastructures
    (nom, slug, type, puissance_mw, puissance_libelle, localisation, statut) VALUES
('Boali I', 'boali-1', 'hydroelectrique', NULL, 'À confirmer', 'Boali', 'en_service'),
('Boali II', 'boali-2', 'hydroelectrique', NULL, 'À confirmer', 'Boali', 'en_service'),
('Boali II Bis', 'boali-2-bis', 'hydroelectrique', NULL, 'À confirmer', 'Boali', 'en_service'),
('Sakaï 1', 'sakai-1', 'solaire', 15.00, '15 MWc', 'Sakaï', 'en_service'),
('Sakaï 2', 'sakai-2', 'solaire', NULL, 'Objectif 60 MW', 'Sakaï', 'en_construction'),
('Danzi', 'danzi', 'solaire_stockage', 25.00, '25 MWc + 30 MWh stockage', 'Danzi', 'en_service'),
('Centrale thermique de Bangui', 'centrale-thermique-bangui', 'thermique', 10.00, '10 MW', 'Bangui', 'en_service');

INSERT INTO partenaires (nom, pays, domaine_cooperation) VALUES
('République populaire de Chine', 'Chine', 'Coopération énergétique — notamment la centrale solaire Sakaï 1.'),
('Fonds saoudien pour le développement', 'Arabie saoudite', 'Financement d’infrastructures électriques, notamment la centrale thermique de Bangui.'),
('Banque mondiale', 'International', 'PURACEL, PARSE, Danzi, réseaux électriques, accès à l’électricité.'),
('Banque africaine de développement', 'International', 'Boali, réseaux, réhabilitation, interconnexion régionale.'),
('Agence Française de Développement (AFD)', 'France', 'Appui au secteur électrique centrafricain.'),
('Émirats arabes unis', 'Émirats arabes unis', 'Partenariat récent autour du projet Sakaï 2.');

INSERT INTO documents (titre, categorie, fichier, description, date_publication) VALUES
('Modèle de rapport annuel', 'rapport_annuel', 'documents/rapport-annuel-modele.pdf', 'Gabarit à remplacer par le rapport annuel officiel dès sa disponibilité.', CURDATE()),
('Grille tarifaire en vigueur', 'tarifs', 'documents/grille-tarifaire.pdf', 'À remplacer par la grille tarifaire officielle validée par l’ENERCA.', CURDATE()),
('Procédure de branchement', 'procedure_branchement', 'documents/procedure-branchement.pdf', 'Étapes pour une demande de branchement au réseau ENERCA.', CURDATE());
