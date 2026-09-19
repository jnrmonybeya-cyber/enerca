-- =============================================================
-- ENERCA — Migration : table historique_actions
-- Enregistre toutes les actions effectuées par les admins
-- et rédacteurs dans le back-office.
-- =============================================================

CREATE TABLE IF NOT EXISTS `historique_actions` (
    `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED     NOT NULL,
    `action`     VARCHAR(120)     NOT NULL COMMENT 'Identifiant de l''action (ex: actualite_ajoutee)',
    `details`    TEXT             NULL     COMMENT 'Informations complémentaires (titre, id cible…)',
    `ip`         VARCHAR(45)      NOT NULL DEFAULT '' COMMENT 'Adresse IP de l''opérateur',
    `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user`    (`user_id`),
    INDEX `idx_action`  (`action`),
    INDEX `idx_created` (`created_at`),
    CONSTRAINT `fk_historique_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
