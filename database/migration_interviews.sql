-- ============================================================
-- ENERCA — Migration : champs interview enrichis
-- Ajoute contexte, resume, echange à la table medias
-- À exécuter une seule fois dans phpMyAdmin
-- ============================================================
SET NAMES utf8mb4;

ALTER TABLE medias
    ADD COLUMN IF NOT EXISTS contexte  TEXT NULL AFTER legende,
    ADD COLUMN IF NOT EXISTS resume    TEXT NULL AFTER contexte,
    ADD COLUMN IF NOT EXISTS echange   LONGTEXT NULL AFTER resume;
