-- ============================================================
--  ENERCA — Migration : types de branchement + abonnés
--  Remplacement de la logique "demandes_branchement" pour la
--  page publique par une page de présentation éditable.
-- ============================================================

-- Table principale : types de branchement
CREATE TABLE IF NOT EXISTS branchements_types (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(60)  NOT NULL UNIQUE,       -- ex: prepaye, postpaye_compteur
    nom             VARCHAR(150) NOT NULL,
    description     TEXT         NOT NULL,
    fonctionnement  TEXT         NOT NULL,              -- comment ça marche
    avantages       TEXT         DEFAULT NULL,
    conditions      TEXT         DEFAULT NULL,          -- conditions d'accès
    icone           VARCHAR(10)  DEFAULT '⚡',
    couleur         VARCHAR(20)  DEFAULT '#1a4e8a',
    ordre           TINYINT UNSIGNED DEFAULT 0,
    actif           TINYINT(1)   NOT NULL DEFAULT 1,
    updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des statistiques d'abonnés (renseignée manuellement via l'admin)
CREATE TABLE IF NOT EXISTS branchements_abonnes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_code       VARCHAR(60)  NOT NULL,              -- prepaye | postpaye
    localite        VARCHAR(100) NOT NULL,
    zone            VARCHAR(60)  DEFAULT NULL,
    nb_compteurs    INT UNSIGNED DEFAULT 0,
    nb_directs      INT UNSIGNED DEFAULT 0,             -- branchements directs (postpayé)
    total           INT UNSIGNED NOT NULL DEFAULT 0,
    mois_reference  VARCHAR(20)  NOT NULL,              -- ex: juillet 2026
    updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_type (type_code),
    INDEX idx_mois (mois_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table : paramètres globaux de la page branchement (intro, contact, etc.)
CREATE TABLE IF NOT EXISTS branchements_page (
    cle             VARCHAR(80) PRIMARY KEY,
    valeur          TEXT        NOT NULL,
    updated_at      TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  Données initiales — Types de branchement
-- ============================================================
INSERT INTO branchements_types (code, nom, description, fonctionnement, avantages, conditions, icone, couleur, ordre) VALUES

('prepaye',
 'Branchement Prépayé',
 'Le client achète de l\'électricité à l\'avance en rechargeant un compteur à prépaiement (compteur à carte ou token). La consommation s\'arrête automatiquement lorsque le crédit est épuisé.',
 'Le client s\'équipe d\'un compteur prépayé fourni par l\'ENERCA. Il achète des unités de crédit (tokens) dans les agences ENERCA, chez les revendeurs agréés ou par mobile money. Le code d\'activation est saisi directement sur le compteur. Dès que le solde atteint zéro, l\'alimentation est coupée jusqu\'à la prochaine recharge.',
 'Pas de facture impayée, pas de pénalité, maîtrise totale de sa consommation, pas de déplacement obligatoire pour payer une facture.',
 'Disponible pour les abonnés résidentiels et commerciaux. Nécessite l\'installation d\'un compteur prépayé agréé par l\'ENERCA.',
 '🔋', '#0f766e', 1),

('postpaye_compteur',
 'Branchement Postpayé — Avec Compteur',
 'L\'abonné dispose d\'un compteur classique. Sa consommation est relevée chaque mois par un agent de l\'ENERCA et une facture lui est émise en fin de mois.',
 'Un compteur électromécanique ou électronique est installé au domicile ou au commerce de l\'abonné. Un agent ENERCA effectue le relevé mensuel. La facture est établie sur la base du nombre de kilowattheures consommés entre deux relevés. L\'abonné règle sa facture dans les délais impartis en agence ou par mobile money.',
 'Facturation précise selon la consommation réelle, possibilité de suivre son historique de consommation, adapté aux gros consommateurs.',
 'Ouvert à tous les types d\'abonnés (résidentiel, commercial, industriel, administratif). Un justificatif d\'adresse et une pièce d\'identité sont requis.',
 '⚡', '#1a4e8a', 2),

('postpaye_direct',
 'Branchement Postpayé — Branchement Direct',
 'L\'abonné est raccordé au réseau sans compteur individuel. Sa consommation est estimée forfaitairement chaque mois sur la base d\'une puissance déclarée ou d\'un usage convenu avec l\'ENERCA.',
 'L\'abonné est raccordé directement au réseau ENERCA. En l\'absence de compteur, la facturation est forfaitaire et établie selon la puissance souscrite et la nature du branchement. Ce mode est courant dans les zones où le déploiement de compteurs n\'est pas encore achevé. Le règlement s\'effectue mensuellement comme pour un abonné avec compteur.',
 'Accès rapide à l\'électricité même sans compteur disponible immédiatement, facturation prévisible grâce au forfait.',
 'Accordé dans les zones en attente d\'équipement ou sur décision de l\'ENERCA. Régularisation prévue lors du déploiement des compteurs.',
 '🔗', '#7c3aed', 3),

('mt',
 'Branchement Moyenne Tension (MT)',
 'Destiné aux grands consommateurs industriels ou aux entités qui nécessitent une alimentation directe en moyenne tension depuis le réseau de transport de l\'ENERCA.',
 'Le client est raccordé directement sur le réseau MT (15 kV ou 30 kV). Il doit disposer de son propre poste de transformation privé (cabine HTA/BT). L\'ENERCA effectue le raccordement en amont du poste du client. La facturation est établie sur la base de la puissance souscrite et de la consommation relevée par un compteur MT.',
 'Alimentation de forte puissance, tarification MT avantageuse pour les gros volumes, alimentation plus stable.',
 'Réservé aux industriels, grandes entreprises et entités administratives avec une consommation élevée. Nécessite un poste de transformation privé et un dossier technique validé par l\'ENERCA.',
 '🏭', '#b45309', 4),

('bt_tc',
 'Branchement Basse Tension / Triphasé ou Compteur Collectif (BT/TC)',
 'Raccordement en basse tension pour les abonnés collectifs (immeubles, résidences) ou les abonnés triphasés ayant des besoins en puissance supérieurs au branchement monophasé classique.',
 'Le raccordement est réalisé sur le réseau basse tension (220/380 V). Pour les triphasés, les trois phases sont amenées jusqu\'au compteur ou au tableau de distribution du client. Pour les compteurs collectifs, un seul point de raccordement dessert plusieurs logements avec un compteur divisionnaire par unité.',
 'Adapté aux usages industriels légers, ateliers, cliniques, résidences collectives. Puissance disponible plus élevée qu\'un branchement monophasé.',
 'Accessible aux particuliers et entités collectives après étude technique de l\'ENERCA. Un devis technique est établi avant travaux.',
 '🔌', '#0369a1', 5);

-- ============================================================
--  Données initiales — Statistiques abonnés (août 2026)
-- ============================================================

-- Prépayés
INSERT INTO branchements_abonnes (type_code, localite, zone, nb_compteurs, nb_directs, total, mois_reference) VALUES
('prepaye', 'Bangui',         'Zone I',  0, 0, 10318, 'août 2026'),
('prepaye', 'Bangui',         'Zone II', 0, 0,  3845, 'août 2026'),
('prepaye', 'Bangui',         'Zone III',0, 0, 10679, 'août 2026'),
('prepaye', 'Boali',          NULL,      0, 0,   671, 'août 2026'),
('prepaye', 'Berbérati',      NULL,      0, 0,   873, 'août 2026'),
('prepaye', 'Beloko',         NULL,      0, 0,    99, 'août 2026'),
('prepaye', 'Bambari',        NULL,      0, 0,   776, 'août 2026'),
('prepaye', 'Route de Boali', NULL,      0, 0,   388, 'août 2026'),
('prepaye', 'Sibut',          NULL,      0, 0,    83, 'août 2026'),
('prepaye', 'Kaga-Bandoro',   NULL,      0, 0,    66, 'août 2026');

-- Postpayés (juillet 2026)
INSERT INTO branchements_abonnes (type_code, localite, zone, nb_compteurs, nb_directs, total, mois_reference) VALUES
('postpaye_compteur', 'Bangui', 'Zone 1',        1943,  2215,  4154, 'juillet 2026'),
('postpaye_compteur', 'Bangui', 'Zone 2',        9218, 11184, 20402, 'juillet 2026'),
('postpaye_compteur', 'Bangui', 'Zone 3 A',      6568,  7939, 14507, 'juillet 2026'),
('postpaye_compteur', 'Bangui', 'Zone 3 B',      6502,  8830, 15332, 'juillet 2026'),
('postpaye_compteur', 'Bangui', 'Administration',  251,     7,   258, 'juillet 2026'),
('postpaye_compteur', 'Bambari','Administration',   23,     2,    25, 'juillet 2026');

-- MT / BT-TC (juillet 2026)
INSERT INTO branchements_abonnes (type_code, localite, zone, nb_compteurs, nb_directs, total, mois_reference) VALUES
('mt',    'National', NULL, 132, 0, 132, 'juillet 2026'),
('bt_tc', 'National', NULL, 117, 0, 117, 'juillet 2026');

-- ============================================================
--  Paramètres de la page
-- ============================================================
INSERT INTO branchements_page (cle, valeur) VALUES
('intro_titre',   'Types de branchement ENERCA'),
('intro_texte',   'L\'ENERCA propose plusieurs modes de raccordement au réseau électrique, adaptés à chaque situation : particuliers, entreprises, industriels ou administrations. Découvrez ci-dessous les différents types de branchement disponibles ainsi que les statistiques d\'abonnés associées.'),
('contact_texte', 'Pour toute demande de raccordement, rendez-vous dans l\'agence ENERCA la plus proche ou contactez notre guichet commercial à Bangui.'),
('mois_reference','août 2026');
