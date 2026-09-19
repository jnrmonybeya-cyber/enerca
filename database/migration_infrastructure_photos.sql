-- ============================================================
-- ENERCA — Migration : galerie photos des infrastructures
-- À exécuter une seule fois dans la base `enerca`
-- ============================================================
USE enerca;

-- Table galerie : plusieurs photos par infrastructure
CREATE TABLE IF NOT EXISTS infrastructure_photos (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    infra_id     INT NOT NULL,
    fichier      VARCHAR(255) NOT NULL,          -- nom du fichier dans uploads/infrastructures/
    legende      VARCHAR(255) NULL,              -- légende facultative
    ordre        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (infra_id) REFERENCES infrastructures(id) ON DELETE CASCADE,
    INDEX idx_infra_ordre (infra_id, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Colonne date_mise_en_service si absente (ajout défensif)
ALTER TABLE infrastructures
    ADD COLUMN IF NOT EXISTS date_mise_en_service DATE NULL AFTER statut;

-- Colonne photo_principale si absente (ajout défensif)
ALTER TABLE infrastructures
    ADD COLUMN IF NOT EXISTS photo_principale VARCHAR(255) NULL AFTER date_mise_en_service;
