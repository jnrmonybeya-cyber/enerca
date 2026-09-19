<?php
/**
 * ENERCA — Connexion base de données (PDO)
 * -----------------------------------------------------------
 * Les credentials sont lus depuis config_local.php (non versionné)
 * ou depuis les variables d'environnement du serveur.
 * Jamais de valeurs sensibles en dur dans ce fichier.
 */

// Charger config_local.php s'il existe (dev local + production)
$_configLocal = __DIR__ . '/../config_local.php';
if (file_exists($_configLocal)) {
    require_once $_configLocal;
}
unset($_configLocal);

// Résolution finale : variable d'env > config_local.php > fallback vide
$_db_host    = getenv('ENERCA_DB_HOST') ?: (defined('ENERCA_DB_HOST') ? ENERCA_DB_HOST : 'localhost');
$_db_name    = getenv('ENERCA_DB_NAME') ?: (defined('ENERCA_DB_NAME') ? ENERCA_DB_NAME : '');
$_db_user    = getenv('ENERCA_DB_USER') ?: (defined('ENERCA_DB_USER') ? ENERCA_DB_USER : 'root');
$_db_pass    = getenv('ENERCA_DB_PASS') ?: (defined('ENERCA_DB_PASS') ? ENERCA_DB_PASS : '');
$_db_charset = 'utf8mb4';

if (!defined('DB_HOST')) define('DB_HOST', $_db_host);
if (!defined('DB_NAME')) define('DB_NAME', $_db_name);
if (!defined('DB_USER')) define('DB_USER', $_db_user);
if (!defined('DB_PASS')) define('DB_PASS', $_db_pass);
if (!defined('DB_CHARSET')) define('DB_CHARSET', $_db_charset);

// Nettoyage — ne pas laisser les credentials dans des variables globales
unset($_db_host, $_db_name, $_db_user, $_db_pass, $_db_charset);

/**
 * Retourne une connexion PDO unique (singleton) à la base ENERCA.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8mb4'",
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('[ENERCA][DB] Connexion échouée : ' . $e->getMessage());
            throw new RuntimeException('Connexion à la base de données indisponible.', 0, $e);
        }
    }

    return $pdo;
}
