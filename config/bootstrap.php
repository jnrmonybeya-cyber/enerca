<?php
/**
 * ENERCA — Bootstrap
 * -----------------------------------------------------------
 * À inclure en toute première ligne de chaque page publique,
 * cliente ou d'administration.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0'); // jamais d'erreurs brutes en production

// Chargement anticipé de config_local.php pour que ENERCA_BASE_URL soit dispo ici
$_configLocalEarly = __DIR__ . '/../config_local.php';
if (file_exists($_configLocalEarly) && !defined('ENERCA_DB_HOST')) {
    require_once $_configLocalEarly;
}
unset($_configLocalEarly);

// BASE_URL : depuis config_local si défini, sinon auto-détection
if (!defined('BASE_URL')) {
    if (defined('ENERCA_BASE_URL')) {
        define('BASE_URL', ENERCA_BASE_URL);
    } else {
        // Auto-détection : chemin du dossier racine du projet par rapport à la racine web
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $docRoot   = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
        // Chercher le dossier racine du projet (là où se trouve bootstrap.php/../..)
        $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        if ($docRoot && strpos($projectRoot, $docRoot) === 0) {
            $base = substr($projectRoot, strlen($docRoot));
            define('BASE_URL', rtrim($base, '/'));
        } else {
            define('BASE_URL', '');
        }
    }
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/securite.php';

// Gestionnaire d'exceptions non interceptées
set_exception_handler(function (Throwable $e) {
    error_log('[ENERCA][Non intercepté] ' . $e->getMessage());
    if (!headers_sent()) { http_response_code(500); }
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
       . '<title>Service momentanément indisponible — ENERCA</title></head>'
       . '<body style="font-family:sans-serif;max-width:560px;margin:80px auto;text-align:center;color:#223142;">'
       . '<h1 style="color:#0a2c52;">Service momentanément indisponible</h1>'
       . '<p>Merci de réessayer dans quelques instants. Si le problème persiste, contactez l\'ENERCA.</p>'
       . '</body></html>';
});

// Démarrage sécurisé de la session
enerca_session_start();

// ----------------------------------------------------------------
// Expiration de session inactive (30 min)
// Ne s'applique qu'aux pages qui ont une session active (admin/client).
// Les pages publiques ne sont pas affectées (pas de _derniere_activite).
// ----------------------------------------------------------------
if (!empty($_SESSION['admin_id'])) {
    if (session_verifier_inactivite(1800)) {
        $redirect = BASE_URL . '/admin/auth.php?expired=1';
        header('Location: ' . $redirect);
        exit;
    }
}

// ----------------------------------------------------------------
// En-têtes de sécurité HTTP
// (doublés dans .htaccess pour les serveurs sans mod_headers)
// ----------------------------------------------------------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
