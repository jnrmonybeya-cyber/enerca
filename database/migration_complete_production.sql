-- ============================================================
-- ENERCA — Migration complète pour la production (InfinityFree)
-- À exécuter depuis phpMyAdmin APRÈS avoir importé enerca_infinityfree.sql
-- Ce fichier ajoute toutes les colonnes et tables manquantes
-- de manière idempotente (ALTER TABLE ... ADD COLUMN IF NOT EXISTS).
-- ============================================================
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Table infrastructure_photos (si absente)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS infrastructure_photos (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    infra_id   INT NOT NULL,
    fichier    VARCHAR(255) NOT NULL,
    legende    VARCHAR(255) NULL,
    ordre      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (infra_id) REFERENCES infrastructures(id) ON DELETE CASCADE,
    INDEX idx_infra_ordre (infra_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Colonnes manquantes dans infrastructures
-- ------------------------------------------------------------
ALTER TABLE infrastructures
    ADD COLUMN IF NOT EXISTS types_supplementaires JSON NULL
        COMMENT 'Types additionnels pour sites hybrides'
        AFTER type;

ALTER TABLE infrastructures
    ADD COLUMN IF NOT EXISTS date_mise_en_service DATE NULL
        AFTER statut;

ALTER TABLE infrastructures
    ADD COLUMN IF NOT EXISTS photo_principale VARCHAR(255) NULL
        AFTER date_mise_en_service;

-- ------------------------------------------------------------
-- Table rate_limit (créée dynamiquement par securite.php mais
-- on la crée ici pour éviter les erreurs de permission)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rate_limit (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip            VARCHAR(45) NOT NULL,
    action        VARCHAR(60) NOT NULL,
    tentatives    INT UNSIGNED NOT NULL DEFAULT 1,
    premier_essai DATETIME NOT NULL,
    INDEX idx_ip_action (ip, action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Table partenaires — colonnes supplémentaires si manquantes
-- ------------------------------------------------------------
ALTER TABLE partenaires
    ADD COLUMN IF NOT EXISTS type_partenaire VARCHAR(100) NULL
        AFTER pays;

ALTER TABLE partenaires
    ADD COLUMN IF NOT EXISTS ordre INT NOT NULL DEFAULT 0
        AFTER site_web;

ALTER TABLE partenaires
    ADD COLUMN IF NOT EXISTS actif TINYINT(1) NOT NULL DEFAULT 1
        AFTER ordre;

-- ------------------------------------------------------------
-- Table medias — colonnes supplémentaires si manquantes
-- ------------------------------------------------------------
ALTER TABLE medias
    ADD COLUMN IF NOT EXISTS ordre INT NOT NULL DEFAULT 0
        AFTER legende;

ALTER TABLE medias
    ADD COLUMN IF NOT EXISTS actif TINYINT(1) NOT NULL DEFAULT 1
        AFTER ordre;

-- ------------------------------------------------------------
-- Table actualites — colonnes supplémentaires si manquantes
-- ------------------------------------------------------------
ALTER TABLE actualites
    ADD COLUMN IF NOT EXISTS vues INT NOT NULL DEFAULT 0
        AFTER date_publication;

-- Vérification finale
SELECT 'Migration complète effectuée avec succès.' AS statut;
