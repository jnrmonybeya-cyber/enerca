<?php
/**
 * ENERCA — Garde d'authentification pour le panneau d'administration.
 * À inclure juste après config/bootstrap.php sur chaque page admin protégée.
 *
 * $rolesAutorises (optionnel, à définir AVANT l'include) restreint l'accès
 * à certains rôles, ex: $rolesAutorises = ['super_admin','admin'];
 */
if (empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/admin/auth.php');
    exit;
}

$adminCourant = null;
try {
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND actif = 1 LIMIT 1");
    $stmt->execute([$_SESSION['admin_id']]);
    $adminCourant = $stmt->fetch() ?: null;
} catch (Throwable $e) {
    $adminCourant = null;
}

if (!$adminCourant) {
    session_destroy();
    header('Location: ' . BASE_URL . '/admin/auth.php');
    exit;
}

if (!empty($rolesAutorises) && !in_array($adminCourant['role'], $rolesAutorises, true)) {
    http_response_code(403);
    die("Accès refusé : votre rôle ne permet pas d'accéder à cette section.");
}
