<?php
/**
 * ENERCA — Helpers de sécurité
 * -----------------------------------------------------------
 * Session sécurisée, protection CSRF, échappement XSS,
 * limitation des tentatives de connexion, rate-limiting par IP,
 * expiration de session inactive.
 */

/* ================================================================
   SESSION SÉCURISÉE
   ================================================================ */

function enerca_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/* ================================================================
   EXPIRATION DE SESSION INACTIVE (30 minutes)
   ================================================================ */

/**
 * Vérifie l'inactivité de la session.
 * À appeler après enerca_session_start().
 * Retourne true si la session vient d'expirer (le appelant doit détruire + rediriger).
 */
function session_verifier_inactivite(int $dureeMaxSecondes = 1800): bool
{
    $maintenant = time();

    if (isset($_SESSION['_derniere_activite'])) {
        $inactif = $maintenant - (int)$_SESSION['_derniere_activite'];
        if ($inactif > $dureeMaxSecondes) {
            // Session expirée par inactivité
            session_unset();
            session_destroy();
            return true;
        }
    }

    // Mettre à jour l'horodatage d'activité
    $_SESSION['_derniere_activite'] = $maintenant;
    return false;
}

/* ================================================================
   PROTECTION CSRF
   ================================================================ */

function csrf_token(): string
{
    enerca_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

function csrf_verify(): void
{
    enerca_session_start();
    $sent = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        die('Requête invalide (jeton de sécurité manquant ou expiré). Merci de recharger la page.');
    }
}

/* ================================================================
   RATE-LIMITING PAR IP
   ================================================================ */

/**
 * Vérifie si l'IP courante a dépassé le nombre de tentatives autorisées
 * sur une fenêtre de temps donnée.
 *
 * Utilise la table `rate_limit` (créée automatiquement si absent).
 * Retourne true si l'IP est bloquée.
 *
 * @param string $action    Identifiant de l'action (ex: 'login_admin')
 * @param int    $maxEssais Nombre max de tentatives avant blocage
 * @param int    $fenetreS  Fenêtre de temps en secondes (défaut : 10 min)
 */
function rate_limit_depasse(string $action, int $maxEssais = 10, int $fenetreS = 600): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    try {
        $pdo = db();

        // Créer la table si elle n'existe pas
        $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limit (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip         VARCHAR(45) NOT NULL,
            action     VARCHAR(60) NOT NULL,
            tentatives INT UNSIGNED NOT NULL DEFAULT 1,
            premier_essai DATETIME NOT NULL,
            INDEX idx_ip_action (ip, action)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $depuis = date('Y-m-d H:i:s', time() - $fenetreS);

        // Nettoyer les anciennes entrées
        $pdo->prepare("DELETE FROM rate_limit WHERE premier_essai < ?")->execute([$depuis]);

        // Vérifier ou créer l'entrée pour cette IP + action
        $stmt = $pdo->prepare("SELECT * FROM rate_limit WHERE ip = ? AND action = ? AND premier_essai >= ?");
        $stmt->execute([$ip, $action, $depuis]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->prepare("INSERT INTO rate_limit (ip, action, premier_essai) VALUES (?, ?, NOW())")
                ->execute([$ip, $action]);
            return false;
        }

        if ((int)$row['tentatives'] >= $maxEssais) {
            journaliser("rate_limit_bloque|action={$action}|ip={$ip}");
            return true;
        }

        $pdo->prepare("UPDATE rate_limit SET tentatives = tentatives + 1 WHERE id = ?")
            ->execute([$row['id']]);
        return false;

    } catch (Throwable $e) {
        // En cas d'erreur DB, on laisse passer (ne pas bloquer légitimement)
        error_log('[ENERCA][rate_limit] ' . $e->getMessage());
        return false;
    }
}

/**
 * Réinitialise le compteur rate-limit pour une IP + action (après succès).
 */
function rate_limit_reset(string $action): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    try {
        db()->prepare("DELETE FROM rate_limit WHERE ip = ? AND action = ?")->execute([$ip, $action]);
    } catch (Throwable $e) {
        error_log('[ENERCA][rate_limit_reset] ' . $e->getMessage());
    }
}

/* ================================================================
   VALIDATION D'UPLOAD IMAGE RENFORCÉE
   ================================================================ */

/**
 * Valide qu'un fichier uploadé est bien une image réelle.
 * Utilise getimagesize() en plus de mime_content_type() pour
 * détecter les fichiers renommés ou polyglots.
 *
 * @param array  $file       Entrée de $_FILES
 * @param int    $tailleMax  Taille maximale en octets (défaut 10 Mo)
 * @return string|null       null si valide, message d'erreur sinon
 */
function valider_upload_image(array $file, int $tailleMax = 10485760): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return "Aucun fichier sélectionné.";
    if ($file['error'] !== UPLOAD_ERR_OK)     return "Erreur de téléversement (code " . $file['error'] . ").";
    if ($file['size'] > $tailleMax)           return "Fichier trop lourd (max " . round($tailleMax / 1048576) . " Mo).";

    $extOk   = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $mimesOk = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extOk)) return "Extension non autorisée ($ext). Utilisez JPG, PNG, GIF ou WebP.";

    // Vérification MIME via mime_content_type
    $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : null;
    if ($mime && !in_array($mime, $mimesOk)) return "Type MIME non autorisé ($mime).";

    // Vérification structurelle : getimagesize() lit les octets du fichier
    // Un vrai fichier image aura des dimensions valides ; un script PHP renommé non.
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) return "Le fichier ne semble pas être une image valide.";

    $typeImg = $info[2]; // IMAGETYPE_*
    $typesImgOk = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];
    if (!in_array($typeImg, $typesImgOk)) return "Format d'image non accepté.";

    return null; // ✅ valide
}

/* ================================================================
   BRUTE-FORCE — VERROUILLAGE COMPTE
   ================================================================ */

function doit_verrouiller(int $tentatives, int $seuil = 5): bool
{
    return $tentatives >= $seuil;
}

function date_deverrouillage(): string
{
    return date('Y-m-d H:i:s', time() + 15 * 60);
}

/* ================================================================
   UTILITAIRES
   ================================================================ */

function enerca_tronquer(string $texte, int $longueur = 60, string $suffixe = '…'): string
{
    $caracteres = preg_split('//u', $texte, -1, PREG_SPLIT_NO_EMPTY);
    if ($caracteres === false || count($caracteres) <= $longueur) return $texte;
    return implode('', array_slice($caracteres, 0, $longueur)) . $suffixe;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function journaliser(string $action, ?int $userId = null, string $details = ''): void
{
    // Log fichier (error_log)
    $ligne = sprintf(
        "[%s] action=%s user_id=%s ip=%s%s\n",
        date('Y-m-d H:i:s'),
        $action,
        $userId ?? '-',
        $_SERVER['REMOTE_ADDR'] ?? 'cli',
        $details !== '' ? " details=$details" : ''
    );
    error_log($ligne);

    // Log base de données (table historique_actions)
    if ($userId !== null) {
        try {
            db()->prepare(
                "INSERT INTO historique_actions (user_id, action, details, ip, created_at)
                 VALUES (?, ?, ?, ?, NOW())"
            )->execute([
                $userId,
                $action,
                $details !== '' ? $details : null,
                $_SERVER['REMOTE_ADDR'] ?? 'cli',
            ]);
        } catch (Throwable $e) {
            // Silencieux : la table sera créée par la migration SQL
            error_log('[ENERCA][journaliser_bdd] ' . $e->getMessage());
        }
    }
}
