-- ============================================================
-- ENERCA — Migration : données techniques des infrastructures
-- À importer depuis phpMyAdmin (InfinityFree)
-- Idempotent : sans effet si déjà appliqué
-- ============================================================
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. Colonnes techniques dans la table infrastructures
-- ------------------------------------------------------------
ALTER TABLE infrastructures
    ADD COLUMN IF NOT EXISTS puissance_installee_mw  DECIMAL(8,3) NULL
        COMMENT 'Puissance installée en MW (ex: 9.75)'
        AFTER puissance_libelle,

    ADD COLUMN IF NOT EXISTS puissance_disponible_mw DECIMAL(8,3) NULL
        COMMENT 'Puissance réellement disponible en MW (ex: 8.50)'
        AFTER puissance_installee_mw,

    ADD COLUMN IF NOT EXISTS nb_groupes              TINYINT UNSIGNED NULL
        COMMENT 'Nombre de groupes/unités de production'
        AFTER puissance_disponible_mw,

    ADD COLUMN IF NOT EXISTS details_techniques      TEXT NULL
        COMMENT 'Détails techniques libres : modules PV, stockage BESS, etc.'
        AFTER nb_groupes,

    ADD COLUMN IF NOT EXISTS details_barrage         TEXT NULL
        COMMENT 'Infos barrage : longueur, hauteur, capacité lac, etc.'
        AFTER details_techniques,

    ADD COLUMN IF NOT EXISTS interconnexions         TEXT NULL
        COMMENT 'Interconnexions avec autres réseaux (JSON ou texte libre)'
        AFTER details_barrage;

-- ------------------------------------------------------------
-- 2. TABLE infra_transport (lignes HT et interconnexions)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS infra_transport (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_ligne      ENUM('haute_tension','interconnexion','poste') NOT NULL DEFAULT 'haute_tension',
    libelle         VARCHAR(200) NOT NULL COMMENT 'Ex: Boali 2 → Sous-Station B',
    tension_kv      DECIMAL(6,1) NULL     COMMENT 'Tension en kV (ex: 110)',
    capacite_mw     DECIMAL(8,2) NULL     COMMENT 'Capacité de transit max en MW',
    longueur_km     DECIMAL(8,1) NULL     COMMENT 'Longueur de la ligne en km',
    annee_construction YEAR NULL,
    description     TEXT NULL,
    statut          ENUM('en_service','en_construction','en_projet','a_confirmer')
                    NOT NULL DEFAULT 'en_service',
    ordre           TINYINT UNSIGNED NOT NULL DEFAULT 0,
    INDEX idx_type (type_ligne),
    INDEX idx_ordre (ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données initiales — lignes HT selon le document
INSERT INTO infra_transport (type_ligne, libelle, tension_kv, capacite_mw, annee_construction, statut, ordre) VALUES
    ('haute_tension', 'Boali 1 → Sous-Station A (Bangui)',     110, 15.0,  1955, 'en_service', 1),
    ('haute_tension', 'Boali 2 → Sous-Station B (Bangui)',     63,  65.0,  NULL, 'en_service', 2),
    ('haute_tension', 'Danzi → Sous-Station A (Bangui)',       63,  35.0,  NULL, 'en_service', 3),
    ('haute_tension', 'Sakaï → Sous-Station A (Bangui)',       63,  50.0,  NULL, 'en_service', 4),
    ('haute_tension', 'Boali 1 → Boali 2 (liaison)',           63,  NULL,  NULL, 'en_service', 5),
    ('haute_tension', 'Boali 2 → Sakaï (liaison)',             63,  NULL,  NULL, 'en_service', 6),
    ('interconnexion','Importation RDC (Mobayi)',               15,   0.15, NULL, 'en_service', 7),
    ('interconnexion','Exportation vers Zongo (RDC)',           15,   1.50, NULL, 'en_service', 8)
ON DUPLICATE KEY UPDATE libelle = libelle;

-- ------------------------------------------------------------
-- 3. Mise à jour des données techniques des sites existants
--    (par slug — sans risque si le site n'existe pas)
-- ------------------------------------------------------------

-- Boali 1
UPDATE infrastructures SET
    puissance_installee_mw  = 9.75,
    puissance_disponible_mw = 8.50,
    nb_groupes              = 5,
    details_techniques      = '5 groupes (G1 : 1,3 MW ; G2, G3, G4, G5 : 1,8 MW chacun). Rénovée à 9,75 MW installés.',
    details_barrage         = 'Barrage Boali 3 : ouvrage de retenue de 730 m de long et 30 m de haut, mis en service en 1991. Lac de retenue de 30 km, capacité de 250 millions de m³.'
WHERE slug LIKE '%boali%1%' OR slug LIKE '%boali-1%' LIMIT 1;

-- Boali 2
UPDATE infrastructures SET
    puissance_installee_mw  = 20.00,
    puissance_disponible_mw = 19.20,
    nb_groupes              = 4,
    details_techniques      = '4 groupes de 4,8 MW chacun. Puissance installée totale : 20 MW.'
WHERE (slug LIKE '%boali%2%' OR slug LIKE '%boali-2%') AND slug NOT LIKE '%boali-1%' LIMIT 1;

-- Centrale thermique Bangui
UPDATE infrastructures SET
    puissance_installee_mw  = 28.38,
    puissance_disponible_mw = 12.40,
    nb_groupes              = 10,
    details_techniques      = '10 groupes installés (28,38 MW). 3 désaffectés, 1 indisponible. Groupes disponibles : G3, G4 (2,2 MW chacun) + G1 SD, G2 SD, G3 SD, G4 SD (2,0 MW chacun). Puissance disponible : 12,40 MW.'
WHERE slug LIKE '%thermique%bangui%' OR slug LIKE '%bangui%thermique%' LIMIT 1;

-- Sakaï (centrale solaire)
UPDATE infrastructures SET
    puissance_installee_mw  = 15.00,
    puissance_disponible_mw = 13.20,
    nb_groupes              = 12,
    details_techniques      = '33 432 modules photovoltaïques, 54 boîtes de jonction, 12 onduleurs. Puissance installée : 15 MWc. Puissance disponible : 13,20 MW.'
WHERE slug LIKE '%sakai%' OR slug LIKE '%sakaï%' LIMIT 1;

-- Danzi (centrale solaire + stockage)
UPDATE infrastructures SET
    puissance_installee_mw  = 25.60,
    puissance_disponible_mw = 20.40,
    nb_groupes              = 12,
    details_techniques      = '46 984 modules photovoltaïques (25,6 MWc installés), 12 onduleurs (20,4 MW), système de stockage BESS (batteries Lithium) de 30 MWh. Puissance disponible : 20,40 MW.'
WHERE slug LIKE '%danzi%' LIMIT 1;

-- Centres de provinces
UPDATE infrastructures SET
    puissance_installee_mw  = 7.57,
    puissance_disponible_mw = 6.30,
    details_techniques      = 'Réseau de 14 centrales thermiques et hybrides (solaire/diesel) dans les villes de province : Bouar, Berbérati, Bambari et autres. Total installé : 7,57 MW. Puissance disponible : 6,30 MW.'
WHERE slug LIKE '%centre%province%' OR type = 'centre_province' LIMIT 1;

SELECT 'Migration infra_technique appliquée.' AS statut;
