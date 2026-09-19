<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$pageTitle = "Administration — Connexion — ENERCA";
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $motDePasse === '') {
        $erreur = "Merci de renseigner votre e-mail et votre mot de passe.";
    } else {
        try {
            $stmt = db()->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !$user['actif']) {
                $erreur = "Identifiants incorrects.";
            } elseif (!empty($user['verrouille_jusqua']) && strtotime($user['verrouille_jusqua']) > time()) {
                $erreur = "Compte temporairement verrouillé. Merci de réessayer dans quelques minutes.";
            } elseif (!password_verify($motDePasse, $user['mot_de_passe'])) {
                $tentatives = (int)$user['tentatives_echouees'] + 1;
                if (doit_verrouiller($tentatives)) {
                    $upd = db()->prepare("UPDATE users SET tentatives_echouees = ?, verrouille_jusqua = ? WHERE id = ?");
                    $upd->execute([$tentatives, date_deverrouillage(), $user['id']]);
                    $erreur = "Trop de tentatives échouées. Compte verrouillé 15 minutes.";
                } else {
                    $upd = db()->prepare("UPDATE users SET tentatives_echouees = ? WHERE id = ?");
                    $upd->execute([$tentatives, $user['id']]);
                    $erreur = "Identifiants incorrects.";
                }
                journaliser('admin_connexion_echouee', $user['id']);
            } else {
                $upd = db()->prepare("UPDATE users SET tentatives_echouees = 0, verrouille_jusqua = NULL, derniere_connexion = NOW() WHERE id = ?");
                $upd->execute([$user['id']]);

                session_regenerate_id(true);
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_role'] = $user['role'];

                journaliser('admin_connexion_reussie', $user['id']);
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
                exit;
            }
        } catch (Throwable $e) {
            $erreur = "Service momentanément indisponible.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-shell">
    <div class="auth-card">
        <div class="form-card">
            <h2 style="margin-bottom:6px;">Administration ENERCA</h2>
            <p style="margin-bottom:24px;">Accès réservé aux membres autorisés de l'ENERCA.</p>
            <?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" class="form-control" required autofocus>
                </div>
                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
