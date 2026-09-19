-- ============================================================
-- ENERCA — Migration : table gouvernance
-- À importer depuis phpMyAdmin (InfinityFree)
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS gouvernance (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(150) NOT NULL COMMENT 'Nom complet ex: Mony Beya Bienvenu',
    titre       VARCHAR(200) NOT NULL COMMENT 'Fonction ex: Directeur Général',
    photo       VARCHAR(255) NULL     COMMENT 'Nom du fichier dans uploads/gouvernance/',
    biographie  TEXT         NULL     COMMENT 'Texte court optionnel',
    ordre       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    actif       TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ordre (ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données initiales d'exemple (à modifier en admin)
INSERT INTO gouvernance (nom, titre, ordre) VALUES
    ('Mony Beya Bienvenu', 'Directeur Général',                     1),
    ('Membre à renseigner', 'Directeur Général Adjoint',            2),
    ('Membre à renseigner', 'Directeur Financier',                  3),
    ('Membre à renseigner', 'Directeur Technique',                  4)
ON DUPLICATE KEY UPDATE nom = nom;

SELECT 'Migration gouvernance appliquée.' AS statut;
