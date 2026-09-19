-- ============================================================
-- ENERCA — Migration : table partenaires
-- Ajoute logo, description_impact et drapeau
-- À exécuter une seule fois dans phpMyAdmin
-- ============================================================
SET NAMES utf8mb4;

ALTER TABLE partenaires
    ADD COLUMN IF NOT EXISTS logo VARCHAR(255) NULL AFTER pays,
    ADD COLUMN IF NOT EXISTS drapeau VARCHAR(10) NULL AFTER logo,
    ADD COLUMN IF NOT EXISTS description_impact TEXT NULL AFTER domaine_cooperation;
