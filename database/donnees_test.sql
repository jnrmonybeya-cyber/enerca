-- ============================================================
-- ENERCA — Données de test (espace client)
-- Ce script insère un client de démonstration avec :
--   • 12 mois de consommations
--   • 12 factures correspondantes (mix payée / impayée)
--   • 2 paiements validés
--
-- Mot de passe du compte client de test : test1234
-- Numéro client : CLI-2025-DEMO1
-- E-mail : demo@enerca.cf
--
-- ⚠️ À NE PAS EXÉCUTER en production.
-- Exécuter via : php database/inserer_donnees_test.php
-- ou importer directement dans phpMyAdmin.
-- ============================================================
SET NAMES utf8mb4;
USE enerca;

-- Supprimer le client de test s'il existe déjà (pour pouvoir relancer)
DELETE FROM clients WHERE numero_client = 'CLI-2025-DEMO1';

-- -------------------------------------------------------
-- CLIENT DE TEST
-- mot de passe : test1234  (hash bcrypt ci-dessous)
-- -------------------------------------------------------
INSERT INTO clients
    (numero_client, nom, prenom, email, telephone, quartier, ville, adresse, mot_de_passe, solde, actif)
VALUES (
    'CLI-2025-DEMO1',
    'NGUEMA',
    'Marie-Claire',
    'demo@enerca.cf',
    '+236 75 12 34 56',
    'Combattant',
    'Bangui',
    'Avenue Boganda, Quartier Combattant, Bangui',
    '$2y$12$5jK8zVBFq0Zl0yS6h0xX5eJmXsK4tN9aL7cQwV2p3MnR1oU6bPdGa',  -- test1234
    15000.00,
    1
);

-- Récupérer l'ID du client inséré
SET @cid = LAST_INSERT_ID();

-- -------------------------------------------------------
-- 12 MOIS DE CONSOMMATIONS (août 2025 → juillet 2026)
-- Relevés progressifs simulant une consommation réelle
-- -------------------------------------------------------
INSERT INTO consommations (client_id, periode, consommation_kwh, releve_precedent, releve_actuel) VALUES
(@cid, '2025-08', 142.50, 1000.00, 1142.50),
(@cid, '2025-09', 138.00, 1142.50, 1280.50),
(@cid, '2025-10', 155.20, 1280.50, 1435.70),
(@cid, '2025-11', 163.40, 1435.70, 1599.10),
(@cid, '2025-12', 178.80, 1599.10, 1777.90),
(@cid, '2026-01', 185.60, 1777.90, 1963.50),
(@cid, '2026-02', 171.30, 1963.50, 2134.80),
(@cid, '2026-03', 159.70, 2134.80, 2294.50),
(@cid, '2026-04', 147.90, 2294.50, 2442.40),
(@cid, '2026-05', 168.20, 2442.40, 2610.60),
(@cid, '2026-06', 174.50, 2610.60, 2785.10),
(@cid, '2026-07', 181.00, 2785.10, 2966.10);

-- -------------------------------------------------------
-- 12 FACTURES correspondantes
-- Tarif approximatif ENERCA : ~100 FCFA / kWh
-- Statuts : les 9 premières payées, 2 impayées, 1 en retard
-- -------------------------------------------------------
INSERT INTO factures
    (client_id, numero_facture, periode, montant, consommation_kwh, statut, date_emission, date_echeance)
VALUES
(@cid, 'FAC-2025-08-DEMO1', '2025-08', 14250,  142.50, 'payee',     '2025-08-31', '2025-09-15'),
(@cid, 'FAC-2025-09-DEMO1', '2025-09', 13800,  138.00, 'payee',     '2025-09-30', '2025-10-15'),
(@cid, 'FAC-2025-10-DEMO1', '2025-10', 15520,  155.20, 'payee',     '2025-10-31', '2025-11-15'),
(@cid, 'FAC-2025-11-DEMO1', '2025-11', 16340,  163.40, 'payee',     '2025-11-30', '2025-12-15'),
(@cid, 'FAC-2025-12-DEMO1', '2025-12', 17880,  178.80, 'payee',     '2025-12-31', '2026-01-15'),
(@cid, 'FAC-2026-01-DEMO1', '2026-01', 18560,  185.60, 'payee',     '2026-01-31', '2026-02-15'),
(@cid, 'FAC-2026-02-DEMO1', '2026-02', 17130,  171.30, 'payee',     '2026-02-28', '2026-03-15'),
(@cid, 'FAC-2026-03-DEMO1', '2026-03', 15970,  159.70, 'payee',     '2026-03-31', '2026-04-15'),
(@cid, 'FAC-2026-04-DEMO1', '2026-04', 14790,  147.90, 'payee',     '2026-04-30', '2026-05-15'),
(@cid, 'FAC-2026-05-DEMO1', '2026-05', 16820,  168.20, 'en_retard', '2026-05-31', '2026-06-15'),
(@cid, 'FAC-2026-06-DEMO1', '2026-06', 17450,  174.50, 'impayee',   '2026-06-30', '2026-07-15'),
(@cid, 'FAC-2026-07-DEMO1', '2026-07', 18100,  181.00, 'impayee',   '2026-07-31', '2026-08-15');

-- -------------------------------------------------------
-- 2 PAIEMENTS validés (pour les factures août + sept 2025)
-- -------------------------------------------------------
SET @f1 = (SELECT id FROM factures WHERE numero_facture = 'FAC-2025-08-DEMO1');
SET @f2 = (SELECT id FROM factures WHERE numero_facture = 'FAC-2025-09-DEMO1');

INSERT INTO paiements (client_id, facture_id, montant, moyen_paiement, reference_transaction, statut, date_paiement)
VALUES
(@cid, @f1, 14250, 'mobile_money', 'MM-2025-08-0001', 'valide', '2025-09-10 10:22:00'),
(@cid, @f2, 13800, 'mobile_money', 'MM-2025-09-0002', 'valide', '2025-10-08 14:05:00');

-- -------------------------------------------------------
-- 1 TICKET DE PANNE pour avoir quelque chose dans le dash
-- -------------------------------------------------------
INSERT INTO tickets_panne
    (numero_ticket, client_id, nom_declarant, numero_client_saisi, quartier,
     type_panne, description, statut, created_at)
VALUES (
    '#ENERCA-2026-0001',
    @cid,
    'NGUEMA Marie-Claire',
    'CLI-2025-DEMO1',
    'Combattant',
    'baisse_tension',
    'Baisse de tension constatée le soir entre 18h et 22h depuis 3 jours. Les ampoules clignotent.',
    'intervention_programmee',
    '2026-07-20 08:30:00'
);
