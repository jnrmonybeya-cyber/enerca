<?php
/**
 * ENERCA — Script d'installation du premier compte administrateur.
 * -----------------------------------------------------------
 * ⚠️  USAGE UNIQUE : supprimez ce fichier immédiatement après l'avoir utilisé.
 * ⚠️  NE LAISSEZ JAMAIS ce fichier sur le serveur de production.
 *
 * 1. Uploadez ce fichier sur le serveur dans le dossier /database/
 * 2. Ouvrez https://enerca.freehosting.dev/database/installer_admin.php
 * 3. Remplissez le formulaire et créez le compte
 * 4. SUPPRIMEZ ce fichier du serveur immédiatement
 */

// Clé secrète simple pour éviter qu'un inconnu n'accède à ce script.
// Changez cette valeur avant d'uploader.
define('CLE_SECRETE', 'enerca2026');

require_once __DIR__ . '/../config/database.php';

$message = '';
$erreur  = '';
$succes  = false;

// Vérifie si un admin existe déjà
$adminExiste = false;
try {
    $count = db()->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND actif = 1")->fetchColumn();
    $adminExiste = (int)$count > 0;
} catch (Throwable $e) {
    $erreur = "Impossible de se connecter à la base de données : " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cle       = $_POST['cle_secrete'] ?? '';
    $nom       = trim($_POST['nom'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $mdp       = $_POST['mot_de_passe'] ?? '';
    $mdpConfirm = $_POST['mot_de_passe_confirm'] ?? '';

    if ($cle !== CLE_SECRETE) {
        $erreur = "Clé secrète incorrecte.";
    } elseif ($nom === '' || $email === '' || $mdp === '') {
        $erreur = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "Adresse e-mail invalide.";
    } elseif (strlen($mdp) < 10) {
        $erreur = "Le mot de passe doit contenir au moins 10 caractères.";
    } elseif ($mdp !== $mdpConfirm) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO users (nom, email, mot_de_passe, role, actif) VALUES (?, ?, ?, 'super_admin', 1)");
            $stmt->execute([$nom, $email, password_hash($mdp, PASSWORD_DEFAULT)]);
            $succes  = true;
            $message = "Compte super_admin créé pour <strong>" . htmlspecialchars($email) . "</strong>. Supprimez ce fichier maintenant !";
        } catch (Throwable $e) {
            $erreur = "Erreur lors de la création : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Installation admin — ENERCA</title>
<style>
    body { font-family: sans-serif; max-width: 520px; margin: 60px auto; padding: 0 20px; color: #223142; }
    h1 { color: #0a2c52; font-size: 1.4rem; }
    .warning { background: #fff3cd; border-left: 4px solid #f2a900; padding: 12px 16px; margin: 16px 0; border-radius: 4px; font-size: 0.9rem; }
    .error   { background: #fde8e8; border-left: 4px solid #c0392b; padding: 12px 16px; margin: 16px 0; border-radius: 4px; }
    .success { background: #e8f8ea; border-left: 4px solid #27ae60; padding: 14px 16px; margin: 16px 0; border-radius: 4px; }
    label { display: block; font-size: 0.88rem; font-weight: 600; margin: 14px 0 4px; }
    input { width: 100%; padding: 9px 12px; border: 1px solid #c5d0d8; border-radius: 6px; font-size: 1rem; box-sizing: border-box; }
    button { width: 100%; margin-top: 20px; padding: 11px; background: #0a2c52; color: #fff; border: none; border-radius: 6px; font-size: 1rem; cursor: pointer; }
    button:hover { background: #1a4a7a; }
    a.btn-link { display: inline-block; margin-top: 14px; color: #0a2c52; font-weight: 600; }
</style>
</head>
<body>

<h1>🔧 Installation du compte administrateur</h1>

<div class="warning">
    ⚠️ <strong>Fichier à usage unique.</strong> Supprimez-le immédiatement après création du compte.
</div>

<?php if (!empty($erreur)): ?>
    <div class="error">❌ <?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<?php if ($succes): ?>
    <div class="success">
        ✅ <?= $message ?><br><br>
        <strong>Étapes suivantes :</strong>
        <ol>
            <li>Supprimez <code>database/installer_admin.php</code> du serveur.</li>
            <li><a href="/admin/auth.php">Connectez-vous à l'administration →</a></li>
        </ol>
    </div>

<?php elseif ($adminExiste): ?>
    <div class="warning">
        Un compte super_admin existe déjà. Ce script n'est plus nécessaire.<br>
        <a href="/admin/auth.php">→ Aller à la connexion admin</a>
    </div>

<?php else: ?>
    <form method="post">
        <label for="cle_secrete">Clé secrète</label>
        <input type="password" id="cle_secrete" name="cle_secrete" required placeholder="Clé définie dans le fichier">

        <label for="nom">Nom complet</label>
        <input type="text" id="nom" name="nom" required placeholder="ex : Jean Dupont" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">

        <label for="email">E-mail de connexion</label>
        <input type="email" id="email" name="email" required placeholder="admin@enerca.cf" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <label for="mot_de_passe">Mot de passe (min. 10 caractères)</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <label for="mot_de_passe_confirm">Confirmer le mot de passe</label>
        <input type="password" id="mot_de_passe_confirm" name="mot_de_passe_confirm" required>

        <button type="submit">Créer le compte administrateur</button>
    </form>
<?php endif; ?>

</body>
</html>
