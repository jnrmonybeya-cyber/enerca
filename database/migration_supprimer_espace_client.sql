-- ============================================================
--  ENERCA — Migration : suppression complète de l'espace client
-- ============================================================
--
--  À exécuter UNE SEULE FOIS via phpMyAdmin ou la CLI MySQL,
--  sur l'environnement local ET sur l'hébergement de production.
--
--  Prérequis : les fichiers PHP du dossier client/ et les scripts
--  de données de test (inserer_donnees_test.php, donnees_test.sql)
--  doivent avoir été supprimés au préalable (c'est déjà fait).
--
--  Cette migration est idempotente : DROP TABLE IF EXISTS ne
--  retourne pas d'erreur si la table n'existe pas.
-- ============================================================

SET NAMES utf8mb4;

-- Désactiver temporairement les contraintes FK pour éviter les
-- erreurs d'ordre de suppression
SET FOREIGN_KEY_CHECKS = 0;

-- Historique des changements de statut des tickets
DROP TABLE IF EXISTS tickets_panne_historique;

-- Tickets de panne signalés (anciennement liés aux clients)
DROP TABLE IF EXISTS tickets_panne;

-- Historique de consommation mensuelle par abonné
DROP TABLE IF EXISTS consommations;

-- Factures émises aux clients
DROP TABLE IF EXISTS factures;

-- Paiements effectués par les clients
DROP TABLE IF EXISTS paiements;

-- Notifications envoyées aux clients et aux admins
DROP TABLE IF EXISTS notifications;

-- Comptes clients (abonnés ENERCA)
DROP TABLE IF EXISTS clients;

-- Réactiver les contraintes FK
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  Tables CONSERVÉES (utilisées par le site ou l'admin)
-- ============================================================
--  users                  → comptes administrateurs back-office
--  rate_limit             → anti-brute-force login admin
--  infrastructures        → page infrastructures publique
--  centrales              → liée aux infrastructures
--  infrastructure_photos  → galerie des infrastructures
--  infra_transport        → lignes HT et interconnexions
--  partenaires            → page partenaires
--  projets                → page projets
--  projets_partenaires    → liaison projets/partenaires
--  evenements_histoire    → timeline historique
--  actualites             → page actualités
--  documents              → bibliothèque documentaire
--  medias                 → médiathèque
--  gouvernance            → page gouvernance
--  metiers                → page nos métiers
--  statistiques           → chiffres clés accueil
--  contenu_site           → textes éditables des pages
--  messages_contact       → formulaire de contact
--  donnees_production     → tableau de bord électricité
--  branchements_types     → types de branchement (page publique)
--  branchements_abonnes   → statistiques abonnés par type
--  branchements_page      → textes de la page branchement
--  demandes_branchement   → formulaire public de demande (si applicable)
-- ============================================================

SELECT 'Migration espace client supprimée avec succès.' AS statut;
