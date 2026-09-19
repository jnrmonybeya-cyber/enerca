-- ============================================================
-- ENERCA — Migration : nouvelles fonctionnalités
-- Chiffres clés dynamiques, métiers, guichet unique,
-- images actualités
-- À importer depuis phpMyAdmin (InfinityFree)
-- Idempotent : sans effet si déjà appliqué
-- ============================================================
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. TABLE statistiques (chiffres clés accueil)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS statistiques (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle     VARCHAR(120) NOT NULL COMMENT 'Ex: Abonnés actifs',
    valeur      VARCHAR(40)  NOT NULL COMMENT 'Ex: 48000',
    unite       VARCHAR(30)  NOT NULL DEFAULT '' COMMENT 'Ex: clients, MW, %',
    icone       VARCHAR(10)  NOT NULL DEFAULT '⚡' COMMENT 'Emoji ou code icône',
    description VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Sous-texte optionnel',
    ordre       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    actif       TINYINT(1) NOT NULL DEFAULT 1,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données initiales (remplacer par les vraies valeurs)
INSERT INTO statistiques (libelle, valeur, unite, icone, description, ordre) VALUES
    ('Abonnés actifs',          '48 000',  'clients',   '👥', 'Clients raccordés au réseau ENERCA',  1),
    ('Puissance installée',     '65',      'MW',        '⚡', 'Capacité totale de production',        2),
    ('Localités desservies',    '12',      'villes',    '🏙️', 'Centres urbains alimentés en électricité', 3),
    ('Zones en électrification','8',       'zones',     '🔧', 'Projets d\'extension en cours',        4)
ON DUPLICATE KEY UPDATE libelle = libelle;

-- ------------------------------------------------------------
-- 2. TABLE metiers (pôles d'activité ENERCA)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS metiers (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug        VARCHAR(80)  NOT NULL UNIQUE,
    titre       VARCHAR(120) NOT NULL,
    icone       VARCHAR(10)  NOT NULL DEFAULT '⚙️',
    accroche    VARCHAR(255) NOT NULL DEFAULT '',
    texte       TEXT         NOT NULL,
    ordre       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    actif       TINYINT(1) NOT NULL DEFAULT 1,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données initiales issues de enerca.php
INSERT INTO metiers (slug, titre, icone, accroche, texte, ordre) VALUES
    ('production',       'Production',       '⚡',
     'Hydroélectricité, solaire et thermique',
     'L''ENERCA exploite un parc de production diversifié : le complexe hydroélectrique de Boali (Boali I, II et II bis), les centrales solaires de Sakaï (15 MWc) et de Danzi (25 MWc avec stockage), ainsi que la centrale thermique de Bangui. L''entreprise poursuit l''extension de ses capacités avec le projet Sakaï 2 (objectif 60 MW).',
     1),
    ('transport',        'Transport',        '🔌',
     'Des centrales aux zones de consommation',
     'L''ENERCA assure l''acheminement de l''énergie électrique depuis les sites de production jusqu''aux postes de distribution, via un réseau de lignes haute tension qui couvre les principales artères du territoire centrafricain. La fiabilité et la sécurité du réseau de transport sont au cœur des priorités de l''entreprise.',
     2),
    ('distribution',     'Distribution',     '🏘️',
     'L''électricité jusqu''aux foyers et entreprises',
     'Le réseau de distribution de l''ENERCA dessert les ménages, les commerces, les entreprises et les administrations publiques dans les principales zones urbaines du pays. L''extension du réseau vers les zones périurbaines et rurales constitue l''un des axes stratégiques du plan de développement.',
     3),
    ('commercialisation','Commercialisation', '💳',
     'Abonnements, facturation et relation client',
     'L''ENERCA gère l''ensemble de la relation commerciale avec ses clients : souscription des abonnements, relevé et facturation, recouvrement, gestion des réclamations et des pannes. Le déploiement des compteurs à prépaiement et la digitalisation des services (espace client en ligne, paiement mobile) sont en cours.',
     4)
ON DUPLICATE KEY UPDATE titre = titre;

-- ------------------------------------------------------------
-- 3. Colonne image_principale dans actualites (si absente)
-- ------------------------------------------------------------
ALTER TABLE actualites
    ADD COLUMN IF NOT EXISTS image_principale VARCHAR(255) NULL
        COMMENT 'Nom du fichier image principal (dans uploads/actualites/)'
        AFTER contenu;

ALTER TABLE actualites
    ADD COLUMN IF NOT EXISTS contenu TEXT NULL
        AFTER resume;

-- ------------------------------------------------------------
-- 4. TABLE demandes_branchement (guichet unique)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS demandes_branchement (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(20)  NOT NULL UNIQUE COMMENT 'Référence unique ex: BRNC-2026-000123',
    nom             VARCHAR(100) NOT NULL,
    prenom          VARCHAR(100) NOT NULL,
    telephone       VARCHAR(30)  NOT NULL,
    email           VARCHAR(150) NOT NULL DEFAULT '',
    type_demande    ENUM('nouveau_branchement','extension','modification','autre')
                    NOT NULL DEFAULT 'nouveau_branchement',
    adresse         VARCHAR(255) NOT NULL,
    quartier        VARCHAR(100) NOT NULL DEFAULT '',
    ville           VARCHAR(100) NOT NULL DEFAULT 'Bangui',
    `usage`         ENUM('residentiel','commercial','industriel','administratif')
                    NOT NULL DEFAULT 'residentiel',
    puissance_demandee VARCHAR(30) NOT NULL DEFAULT '',
    observations    TEXT         NULL DEFAULT NULL,
    statut          ENUM('en_attente','en_traitement','accepte','refuse','archive')
                    NOT NULL DEFAULT 'en_attente',
    note_admin      TEXT         NULL DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_statut    (statut),
    INDEX idx_created   (created_at),
    INDEX idx_reference (reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Dossier d'upload pour les images actualités
--    (création via PHP au premier upload — pas de SQL nécessaire)
-- ------------------------------------------------------------

SELECT 'Migration nouvelles fonctionnalités appliquée avec succès.' AS statut;
