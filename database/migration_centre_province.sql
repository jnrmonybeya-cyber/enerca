-- ============================================================
-- ENERCA — Migration : ajout du type "centre_province"
-- À exécuter depuis phpMyAdmin (InfinityFree)
-- Ce script est idempotent : sans effet si déjà appliqué.
-- ============================================================
SET NAMES utf8mb4;

-- Modifier l'enum de la colonne "type" pour ajouter centre_province
ALTER TABLE infrastructures
    MODIFY COLUMN type ENUM(
        'hydroelectrique',
        'solaire',
        'solaire_stockage',
        'thermique',
        'reseau',
        'centre_province',
        'barrage'
    ) NOT NULL;

SELECT 'Migration centre_province appliquée.' AS statut;
