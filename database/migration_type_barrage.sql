-- ============================================================
-- ENERCA — Migration : remplacement du type "autre" par "barrage"
-- À importer depuis phpMyAdmin (InfinityFree)
-- ============================================================
SET NAMES utf8mb4;

-- 1. Convertir les enregistrements existants "autre" → "barrage"
--    (avant de modifier l'enum pour éviter une erreur de contrainte)
UPDATE infrastructures SET type = 'barrage' WHERE type = 'autre';

-- Même chose dans les types supplémentaires JSON
UPDATE infrastructures
    SET types_supplementaires = REPLACE(types_supplementaires, '"autre"', '"barrage"')
WHERE types_supplementaires LIKE '%autre%';

-- 2. Modifier l'enum pour remplacer 'autre' par 'barrage'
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

-- 3. Vérification
SELECT id, nom, type FROM infrastructures WHERE type = 'barrage';

SELECT 'Migration type barrage appliquée.' AS statut;
