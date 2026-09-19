-- Migration : ajout du champ photo à la table messages_contact
-- À exécuter une seule fois sur la base de données.

ALTER TABLE messages_contact
    ADD COLUMN photo VARCHAR(255) NULL AFTER message;
