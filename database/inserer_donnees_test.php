<?php
/**
 * ENERCA — Script d'insertion des données de test
 * -------------------------------------------------------
 * Usage CLI  :  php database/inserer_donnees_test.php
 * Usage web  :  http://localhost/ENERCA/database/inserer_donnees_test.php
 *               (protégé par clé secrète en mode web)
 *
 * ⚠️  CE SCRIPT EST DESTINÉ AU DÉVELOPPEMENT UNIQUEMENT.
 *     Ne pas laisser accessible en production.
 * -------------------------------------------------------
 */

/* -- Protection basique si accès HTTP ----------------------------- */
$estCLI = php_sapi_name() === 'cli';
if (!$estCLI) {
    // Clé dans l'URL pour éviter l'exécution accidentelle :
    // http://localhost/ENERCA/database/inserer_donnees_test.php?cle=enerca_dev
    $cleAttendue = 'enerca_dev';
    if (($_GET['cle'] ?? '') !== $cleAttendue) {
        http_response_code(403);
        die('Accès refusé. Ajouter ?cle=enerca_dev à l\'URL pour exécuter ce script.');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

require_once __DIR__ . '/../config/bootstrap.php';

/* -- Mot de passe haché pour "test1234" --------------------------- */
// On recalcule ici pour être sûr qu'il correspond à l'algo actuel de PHP.
$mdpHash = password_hash('test1234', PASSWORD_DEFAULT);

$pdo = db();

echo "=== ENERCA — Insertion données de test ===\n\n";

/* ================================================================ *
 * 1. Nettoyer l'éventuel client de test précédent                  *
 * ================================================================ */
try {
    $pdo->prepare("DELETE FROM clients WHERE numero_client = 'CLI-2025-DEMO1'")->execute();
    echo "[OK] Ancien client de test supprimé (s'il existait).\n";
} catch (Throwable $e) {
    echo "[ERREUR] Suppression ancien client : " . $e->getMessage() . "\n";
    exit(1);
}

/* ================================================================ *
 * 2. Insérer le client de test                                     *
 * ================================================================ */
try {
    $stmt = $pdo->prepare(
        "INSERT INTO clients
            (numero_client, nom, prenom, email, telephone, quartier, ville, adresse,
             mot_de_passe, solde, actif)
         VALUES
            ('CLI-2025-DEMO1', 'NGUEMA', 'Marie-Claire', 'demo@enerca.cf',
             '+236 75 12 34 56', 'Combattant', 'Bangui',
             'Avenue Boganda, Quartier Combattant, Bangui',
             ?, 15000.00, 1)"
    );
    $stmt->execute([$mdpHash]);
    $clientId = (int)$pdo->lastInsertId();
    echo "[OK] Client créé — ID=$clientId, N°=CLI-2025-DEMO1, mdp=test1234\n";
} catch (Throwable $e) {
    echo "[ERREUR] Création client : " . $e->getMessage() . "\n";
    exit(1);
}

/* ================================================================ *
 * 3. Consommations (12 mois)                                       *
 * ================================================================ */
$consommations = [
    ['2025-08', 142.50, 1000.00, 1142.50],
    ['2025-09', 138.00, 1142.50, 1280.50],
    ['2025-10', 155.20, 1280.50, 1435.70],
    ['2025-11', 163.40, 1435.70, 1599.10],
    ['2025-12', 178.80, 1599.10, 1777.90],
    ['2026-01', 185.60, 1777.90, 1963.50],
    ['2026-02', 171.30, 1963.50, 2134.80],
    ['2026-03', 159.70, 2134.80, 2294.50],
    ['2026-04', 147.90, 2294.50, 2442.40],
    ['2026-05', 168.20, 2442.40, 2610.60],
    ['2026-06', 174.50, 2610.60, 2785.10],
    ['2026-07', 181.00, 2785.10, 2966.10],
];

$stmtConso = $pdo->prepare(
    "INSERT INTO consommations (client_id, periode, consommation_kwh, releve_precedent, releve_actuel)
     VALUES (?, ?, ?, ?, ?)"
);
$nbConso = 0;
foreach ($consommations as [$periode, $kwh, $relPrev, $relAct]) {
    try {
        $stmtConso->execute([$clientId, $periode, $kwh, $relPrev, $relAct]);
        $nbConso++;
    } catch (Throwable $e) {
        echo "[WARN] Conso $periode : " . $e->getMessage() . "\n";
    }
}
echo "[OK] $nbConso consommations insérées.\n";

/* ================================================================ *
 * 4. Factures (12 mois)                                            *
 * ================================================================ */
$factures = [
    // [période, montant, kWh, statut, date_emission, date_echeance]
    ['2025-08', 14250,  142.50, 'payee',     '2025-08-31', '2025-09-15'],
    ['2025-09', 13800,  138.00, 'payee',     '2025-09-30', '2025-10-15'],
    ['2025-10', 15520,  155.20, 'payee',     '2025-10-31', '2025-11-15'],
    ['2025-11', 16340,  163.40, 'payee',     '2025-11-30', '2025-12-15'],
    ['2025-12', 17880,  178.80, 'payee',     '2025-12-31', '2026-01-15'],
    ['2026-01', 18560,  185.60, 'payee',     '2026-01-31', '2026-02-15'],
    ['2026-02', 17130,  171.30, 'payee',     '2026-02-28', '2026-03-15'],
    ['2026-03', 15970,  159.70, 'payee',     '2026-03-31', '2026-04-15'],
    ['2026-04', 14790,  147.90, 'payee',     '2026-04-30', '2026-05-15'],
    ['2026-05', 16820,  168.20, 'en_retard', '2026-05-31', '2026-06-15'],
    ['2026-06', 17450,  174.50, 'impayee',   '2026-06-30', '2026-07-15'],
    ['2026-07', 18100,  181.00, 'impayee',   '2026-07-31', '2026-08-15'],
];

$stmtFac = $pdo->prepare(
    "INSERT INTO factures
        (client_id, numero_facture, periode, montant, consommation_kwh, statut, date_emission, date_echeance)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);

$facIds    = [];
$nbFac     = 0;
foreach ($factures as [$periode, $montant, $kwh, $statut, $emission, $echeance]) {
    $num = 'FAC-' . str_replace('-', '', $periode) . '-DEMO1';
    try {
        $stmtFac->execute([$clientId, $num, $periode, $montant, $kwh, $statut, $emission, $echeance]);
        $facIds[$periode] = (int)$pdo->lastInsertId();
        $nbFac++;
    } catch (Throwable $e) {
        echo "[WARN] Facture $num : " . $e->getMessage() . "\n";
    }
}
echo "[OK] $nbFac factures insérées.\n";

/* ================================================================ *
 * 5. Paiements pour les 2 premières factures                       *
 * ================================================================ */
$paiements = [
    ['2025-08', 14250, 'MM-2025-08-0001', '2025-09-10 10:22:00'],
    ['2025-09', 13800, 'MM-2025-09-0002', '2025-10-08 14:05:00'],
];
$stmtPay = $pdo->prepare(
    "INSERT INTO paiements
        (client_id, facture_id, montant, moyen_paiement, reference_transaction, statut, date_paiement)
     VALUES (?, ?, ?, 'mobile_money', ?, 'valide', ?)"
);
$nbPay = 0;
foreach ($paiements as [$periode, $montant, $ref, $date]) {
    if (!isset($facIds[$periode])) continue;
    try {
        $stmtPay->execute([$clientId, $facIds[$periode], $montant, $ref, $date]);
        $nbPay++;
    } catch (Throwable $e) {
        echo "[WARN] Paiement $ref : " . $e->getMessage() . "\n";
    }
}
echo "[OK] $nbPay paiements insérés.\n";

/* ================================================================ *
 * 6. Ticket de panne                                               *
 * ================================================================ */
try {
    $pdo->prepare(
        "INSERT INTO tickets_panne
            (numero_ticket, client_id, nom_declarant, numero_client_saisi, quartier,
             type_panne, description, statut, created_at)
         VALUES (?, ?, 'NGUEMA Marie-Claire', 'CLI-2025-DEMO1', 'Combattant',
                 'baisse_tension',
                 'Baisse de tension constatée le soir entre 18h et 22h depuis 3 jours. Les ampoules clignotent.',
                 'intervention_programmee', '2026-07-20 08:30:00')"
    )->execute(['#ENERCA-2026-0001', $clientId]);
    echo "[OK] Ticket de panne inséré.\n";
} catch (Throwable $e) {
    echo "[WARN] Ticket : " . $e->getMessage() . "\n";
}

/* ================================================================ *
 * Résumé final                                                     *
 * ================================================================ */
echo "\n=== TERMINÉ ===\n";
echo "Connectez-vous à l'espace client avec :\n";
echo "  Numéro client : CLI-2025-DEMO1\n";
echo "  Mot de passe  : test1234\n";
