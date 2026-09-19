<?php
/**
 * ENERCA — Création du premier compte administrateur.
 * -----------------------------------------------------------
 * Usage (ligne de commande, jamais via le navigateur) :
 *     php database/creer_premier_admin.php "Nom Prénom" "email@enerca.cf" "MotDePasseSolide123!"
 *
 * ⚠️ Supprimez ce fichier (ou déplacez-le hors du serveur) une fois
 * le premier compte super_admin créé.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die("Ce script ne peut être exécuté que depuis la ligne de commande.");
}

require_once __DIR__ . '/../config/database.php';

[$script, $nom, $email, $motDePasse] = array_pad($argv, 4, null);

if (!$nom || !$email || !$motDePasse) {
    die("Usage : php creer_premier_admin.php \"Nom Prénom\" \"email@enerca.cf\" \"MotDePasseSolide\"\n");
}
if (strlen($motDePasse) < 10) {
    die("Le mot de passe doit contenir au moins 10 caractères.\n");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Adresse e-mail invalide.\n");
}

try {
    $stmt = db()->prepare("INSERT INTO users (nom, email, mot_de_passe, role, actif) VALUES (?,?,?, 'super_admin', 1)");
    $stmt->execute([$nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT)]);
    echo "Compte super administrateur créé avec succès pour {$email}.\n";
} catch (Throwable $e) {
    echo "Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
