-- ============================================================
-- ENERCA — Migration : multi-types par infrastructure
-- Ajoute la colonne types_supplementaires (JSON)
-- qui stocke les types additionnels d'un site hybride.
-- Le type principal reste dans la colonne "type" existante.
-- À exécuter une seule fois dans phpMyAdmin.
-- ============================================================
SET NAMES utf8mb4;

ALTER TABLE infrastructures
    ADD COLUMN IF NOT EXISTS types_supplementaires JSON NULL
    COMMENT 'Types additionnels pour sites hybrides (ex: ["solaire","stockage"])' 
    AFTER type;
