-- ============================================================
-- ENERCA — Import pour InfinityFree / hébergement mutualisé
-- Ce fichier NE contient PAS CREATE DATABASE ni USE
-- car la base est déjà créée dans le panel InfinityFree.
-- Importez directement depuis phpMyAdmin.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- UTILISATEURS BACK-OFFICE (administrateurs / rédacteurs)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('super_admin','admin','redacteur') NOT NULL DEFAULT 'redacteur',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    derniere_connexion DATETIME NULL,
    tentatives_echouees INT NOT NULL DEFAULT 0,
    verrouille_jusqua DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- CLIENTS (abonnés ENERCA — espace client)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_client VARCHAR(30) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NULL,
    telephone VARCHAR(30) NULL,
    quartier VARCHAR(100) NULL,
    ville VARCHAR(100) DEFAULT 'Bangui',
    adresse TEXT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    solde DECIMAL(12,2) NOT NULL DEFAULT 0,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    derniere_connexion DATETIME NULL,
    tentatives_echouees INT NOT NULL DEFAULT 0,
    verrouille_jusqua DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- INFRASTRUCTURES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS infrastructures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    type ENUM('hydroelectrique','solaire','solaire_stockage','thermique','reseau','autre') NOT NULL,
    puissance_mw DECIMAL(8,2) NULL,
    puissance_libelle VARCHAR(50) NULL,
    latitude DECIMAL(10,6) NULL,
    longitude DECIMAL(10,6) NULL,
    localisation VARCHAR(150) NULL,
    description TEXT NULL,
    statut ENUM('en_service','en_construction','en_projet','a_confirmer') NOT NULL DEFAULT 'a_confirmer',
    date_mise_en_service DATE NULL,
    photo_principale VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- CENTRALES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS centrales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    infrastructure_id INT NOT NULL,
    nom VARCHAR(150) NOT NULL,
    type_production ENUM('hydroelectrique','solaire','thermique') NOT NULL,
    puissance_mw DECIMAL(8,2) NULL,
    annee_mise_en_service YEAR NULL,
    description TEXT NULL,
    FOREIGN KEY (infrastructure_id) REFERENCES infrastructures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- PARTENAIRES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS partenaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    pays VARCHAR(100) NULL,
    logo VARCHAR(255) NULL,
    domaine_cooperation TEXT NULL,
    description TEXT NULL,
    site_web VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- PROJETS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projets (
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
    statut_libelle VARCHAR(100) NULL,
    photo_principale VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (infrastructure_id) REFERENCES infrastructures(id) ON DELETE SET NULL,
    FOREIGN KEY (partenaire_id) REFERENCES partenaires(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projets_partenaires (
    projet_id INT NOT NULL,
    partenaire_id INT NOT NULL,
    PRIMARY KEY (projet_id, partenaire_id),
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE,
    FOREIGN KEY (partenaire_id) REFERENCES partenaires(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- EVENEMENTS TIMELINE HISTORIQUE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS evenements_histoire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_evenement VARCHAR(30) NOT NULL,
    annee_tri INT NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- ACTUALITES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS actualites (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- DOCUMENTS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS documents (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- MEDIAS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS medias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('photo','video') NOT NULL,
    album VARCHAR(100) NOT NULL,
    titre VARCHAR(200) NULL,
    fichier VARCHAR(255) NOT NULL,
    miniature VARCHAR(255) NULL,
    legende VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- FACTURES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS factures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    numero_facture VARCHAR(40) NOT NULL UNIQUE,
    periode VARCHAR(20) NOT NULL,
    montant DECIMAL(12,2) NOT NULL,
    consommation_kwh DECIMAL(10,2) NULL,
    statut ENUM('payee','impayee','en_retard') NOT NULL DEFAULT 'impayee',
    date_emission DATE NOT NULL,
    date_echeance DATE NOT NULL,
    fichier_pdf VARCHAR(255) NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- PAIEMENTS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS paiements (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- CONSOMMATIONS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consommations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    periode VARCHAR(20) NOT NULL,
    consommation_kwh DECIMAL(10,2) NOT NULL,
    releve_precedent DECIMAL(10,2) NULL,
    releve_actuel DECIMAL(10,2) NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_client_periode (client_id, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TICKETS DE PANNE
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets_panne (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_ticket VARCHAR(30) NOT NULL UNIQUE,
    client_id INT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tickets_panne_historique (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    statut ENUM('recu','intervention_programmee','technicien_envoye','resolu') NOT NULL,
    commentaire VARCHAR(255) NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets_panne(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- NOTIFICATIONS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NULL,
    user_id INT NULL,
    titre VARCHAR(200) NOT NULL,
    message TEXT NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- DONNEES DE PRODUCTION
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS donnees_production (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_mesure DATE NOT NULL,
    production_hydraulique_mw DECIMAL(8,2) NULL,
    production_solaire_mw DECIMAL(8,2) NULL,
    production_thermique_mw DECIMAL(8,2) NULL,
    puissance_disponible_mw DECIMAL(8,2) NULL,
    est_donnee_demo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_date_mesure (date_mesure)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- MESSAGES DE CONTACT
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages_contact (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(30) NULL,
    categorie ENUM('question_generale','panne','branchement','facturation','reclamation','partenariat') NOT NULL,
    sujet VARCHAR(200) NULL,
    message TEXT NOT NULL,
    traite TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- PHOTOS DE GALERIE POUR INFRASTRUCTURES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS infrastructure_photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    infra_id INT NOT NULL,
    fichier VARCHAR(255) NOT NULL,
    legende VARCHAR(255) NULL,
    ordre INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (infra_id) REFERENCES infrastructures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DONNEES DE REFERENCE (timeline, infrastructures, partenaires)
-- ============================================================

INSERT INTO evenements_histoire
    (date_evenement, annee_tri, titre, description, localisation, puissance, a_confirmer, ordre) VALUES
('Annees 1940', 1940, 'Premiers developpements de l electricite a Bangui',
 'Premiers developpements de l electricite dans la capitale.', 'Bangui', NULL, 1, 10),
('1955', 1955, 'BOALI I',
 'Developpement de l hydroelectricite sur le site de Boali.', 'Boali', 'A confirmer', 1, 20),
('25 octobre 1967', 1967, 'Creation de l ENERCA',
 'Creation de l Energie Centrafricaine.', 'Republique centrafricaine', NULL, 0, 30),
('1976', 1976, 'BOALI II',
 'Renforcement de la production hydroelectrique.', 'Boali', 'A confirmer', 1, 40),
('Annees 1990', 1990, 'Rehabilitations progressives',
 'Renforcement et rehabilitation progressive des infrastructures.', 'RCA', NULL, 1, 50),
('A partir des annees 2000', 2000, 'Reformes du secteur electrique',
 'Reformes et modernisation progressive du secteur electrique.', 'RCA', NULL, 1, 60),
('2021', 2021, 'BOALI II BIS',
 'Renforcement du complexe hydroelectrique.', 'Boali', 'A confirmer', 1, 70),
('2021', 2021, 'Centrale thermique de Bangui',
 'Capacite complementaire de 10 MW.', 'Bangui', '10 MW', 1, 71),
('2023', 2023, 'SAKAI 1',
 'Centrale solaire de 15 MWc, realisee dans le cadre de la cooperation sino-centrafricaine.', 'Sakai', '15 MWc', 1, 80),
('2023', 2023, 'DANZI',
 'Centrale solaire photovoltaique avec stockage par batteries.', 'Danzi', '25 MWc / 30 MWh stockage', 1, 81),
('2023-2025', 2024, 'Modernisation du reseau',
 'SCADA, compteurs a prepaiement, digitalisation, amelioration de l acces a l electricite.', 'RCA', NULL, 1, 90),
('2025-2026', 2026, 'SAKAI 2',
 'Projet solaire majeur - objectif annonce de 60 MW, premiere tranche de 15 MW presentee pour 2026, sous reserve de validation officielle.',
 'Sakai', '60 MW (objectif) / 15 MW (1ere tranche)', 1, 100);

INSERT INTO infrastructures
    (nom, slug, type, puissance_mw, puissance_libelle, localisation, statut) VALUES
('Boali I', 'boali-1', 'hydroelectrique', NULL, 'A confirmer', 'Boali', 'en_service'),
('Boali II', 'boali-2', 'hydroelectrique', NULL, 'A confirmer', 'Boali', 'en_service'),
('Boali II Bis', 'boali-2-bis', 'hydroelectrique', NULL, 'A confirmer', 'Boali', 'en_service'),
('Sakai 1', 'sakai-1', 'solaire', 15.00, '15 MWc', 'Sakai', 'en_service'),
('Sakai 2', 'sakai-2', 'solaire', NULL, 'Objectif 60 MW', 'Sakai', 'en_construction'),
('Danzi', 'danzi', 'solaire_stockage', 25.00, '25 MWc + 30 MWh stockage', 'Danzi', 'en_service'),
('Centrale thermique de Bangui', 'centrale-thermique-bangui', 'thermique', 10.00, '10 MW', 'Bangui', 'en_service');

INSERT INTO partenaires (nom, pays, domaine_cooperation) VALUES
('Republique populaire de Chine', 'Chine', 'Cooperation energetique - notamment la centrale solaire Sakai 1.'),
('Fonds saoudien pour le developpement', 'Arabie saoudite', 'Financement d infrastructures electriques, notamment la centrale thermique de Bangui.'),
('Banque mondiale', 'International', 'PURACEL, PARSE, Danzi, reseaux electriques, acces a l electricite.'),
('Banque africaine de developpement', 'International', 'Boali, reseaux, rehabilitation, interconnexion regionale.'),
('Agence Francaise de Developpement (AFD)', 'France', 'Appui au secteur electrique centrafricain.'),
('Emirats arabes unis', 'Emirats arabes unis', 'Partenariat recent autour du projet Sakai 2.');
