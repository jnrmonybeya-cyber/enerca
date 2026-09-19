-- ============================================================
-- ENERCA — Migration : mise à jour table medias
-- Ajoute le type 'interview' et ajuste la colonne album
-- À exécuter une seule fois dans phpMyAdmin
-- ============================================================
SET NAMES utf8mb4;

-- Élargit l'ENUM type pour inclure 'interview'
ALTER TABLE medias
    MODIFY COLUMN type ENUM('photo','video','interview') NOT NULL;

-- Élargit album pour accepter des noms personnalisés plus longs
ALTER TABLE medias
    MODIFY COLUMN album VARCHAR(150) NOT NULL;
