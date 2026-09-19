<?php
/**
 * ENERCA — Admin : Gestion des utilisateurs back-office
 *
 * Règles de rôles :
 *  - super_admin : peut créer/modifier/supprimer tout le monde (sauf lui-même)
 *                  peut attribuer tous les rôles (super_admin, admin, redacteur)
 *  - admin       : peut créer un admin ou un rédacteur
 *                  NE PEUT PAS supprimer un autre utilisateur
 *                  NE PEUT PAS créer un super_admin
 *                  peut modifier ses propres infos (nom, email, mdp) uniquement
 *  - redacteur   : accès interdit à cette page
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';
$activeMenu = 'utilisateurs';

/* ── Seuls super_admin et admin accèdent à cette page ───────────────── */
if (!in_array($adminCourant['role'], ['super_admin', 'admin'], true)) {
    http_response_code(403);
    require_once __DIR__ . '/inc_layout_top.php';
    echo '<div class="alert alert-error">Votre rôle ne permet pas d\'accéder à cette section.</div>';
    require_once __DIR__ . '/inc_layout_bottom.php';
    exit;
}

$estSuperAdmin = $adminCourant['role'] === 'super_admin';
$estAdmin      = $adminCourant['role'] === 'admin';

/* ── Rôles qu'un admin peut attribuer ───────────────────────────────── */
$rolesDisponibles = $estSuperAdmin
    ? ['redacteur' => 'Rédacteur', 'admin' => 'Administrateur', 'super_admin' => 'Super administrateur']
    : ['redacteur' => 'Rédacteur', 'admin' => 'Administrateur'];   // admin ne peut pas créer de super_admin

$erreur = null;
$succes = null;
$action = $_GET['action'] ?? 'liste';

/* ================================================================
   POST — Enregistrer (créer ou modifier)
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();
    $id              = (int)($_POST['id'] ?? 0);
    $nom             = trim($_POST['nom']   ?? '');
    $email           = trim($_POST['email'] ?? '');
    $role            = $_POST['role']       ?? '';
    $motDePasse      = $_POST['mot_de_passe']         ?? '';
    $motDePasseConf  = $_POST['mot_de_passe_confirm'] ?? '';
    $actif           = isset($_POST['actif']) ? 1 : 0;

    /* ── Restrictions pour le rôle admin ─────────────────────────── */
    if ($estAdmin) {
        /* Un admin ne peut modifier que lui-même OU créer un nouvel utilisateur */
        if ($id && $id !== (int)$adminCourant['id']) {
            http_response_code(403);
            require_once __DIR__ . '/inc_layout_top.php';
            echo '<div class="alert alert-error">Un administrateur ne peut modifier que son propre profil.</div>';
            require_once __DIR__ . '/inc_layout_bottom.php';
            exit;
        }
        /* Un admin ne peut pas s'auto-promouvoir en super_admin */
        if ($role === 'super_admin') {
            $role = 'admin'; // remise en admin silencieuse
        }
        /* Un admin ne peut pas changer le rôle de son propre compte */
        if ($id === (int)$adminCourant['id']) {
            $role = $adminCourant['role']; // verrouillage du rôle actuel
        }
    }

    /* ── Validation commune ───────────────────────────────────────── */
    if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($rolesDisponibles[$role])) {
        $erreur = "Merci de renseigner un nom, un e-mail valide et un rôle.";
        $action = $id ? 'modifier' : 'nouveau';
    } elseif (!$id && strlen($motDePasse) < 10) {
        $erreur = "Le mot de passe initial doit contenir au moins 10 caractères.";
        $action = 'nouveau';
    } elseif ($motDePasse !== '' && $motDePasse !== $motDePasseConf) {
        $erreur = "Mots de passe différents — veuillez saisir deux fois le même mot de passe.";
        $action = $id ? 'modifier' : 'nouveau';
    } else {
        try {
            if ($id) {
                /* ── Modification ─────────────────────────────────── */
                if ($motDePasse !== '') {
                    if (strlen($motDePasse) < 10) {
                        $erreur = "Le nouveau mot de passe doit contenir au moins 10 caractères.";
                        $action = 'modifier';
                    } else {
                        db()->prepare("UPDATE users SET nom=?, email=?, role=?, actif=?, mot_de_passe=? WHERE id=?")
                           ->execute([$nom, $email, $role, $actif, password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
                    }
                } else {
                    db()->prepare("UPDATE users SET nom=?, email=?, role=?, actif=? WHERE id=?")
                       ->execute([$nom, $email, $role, $actif, $id]);
                }
            } else {
                /* ── Création ─────────────────────────────────────── */
                db()->prepare("INSERT INTO users (nom, email, mot_de_passe, role, actif) VALUES (?,?,?,?,?)")
                   ->execute([$nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT), $role, $actif]);
            }
            if (!$erreur) {
                journaliser('utilisateur_enregistre', $adminCourant['id']);
                header('Location: ' . BASE_URL . '/admin/utilisateurs.php?success=1');
                exit;
            }
        } catch (Throwable $e) {
            $erreur = "Enregistrement impossible (l'e-mail est peut-être déjà utilisé).";
            $action = $id ? 'modifier' : 'nouveau';
        }
    }
}

/* ================================================================
   POST — Supprimer
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();

    /* ── Seul le super_admin peut supprimer ──────────────────────── */
    if (!$estSuperAdmin) {
        http_response_code(403);
        require_once __DIR__ . '/inc_layout_top.php';
        echo '<div class="alert alert-error">Seul le super administrateur peut supprimer un compte utilisateur.</div>';
        require_once __DIR__ . '/inc_layout_bottom.php';
        exit;
    }

    $idSuppr = (int)$_POST['id'];
    if ($idSuppr && $idSuppr !== (int)$adminCourant['id']) {
        try {
            db()->prepare("DELETE FROM users WHERE id = ?")->execute([$idSuppr]);
            journaliser('utilisateur_supprime', $adminCourant['id']);
        } catch (Throwable $e) {}
    }
    header('Location: ' . BASE_URL . '/admin/utilisateurs.php?deleted=1');
    exit;
}

/* ================================================================
   Charger pour édition
   ================================================================ */
$item = ['id' => 0, 'nom' => '', 'email' => '', 'role' => 'redacteur', 'actif' => 1];
if (($action === 'modifier') && !empty($_GET['id'])) {
    $cibleId = (int)$_GET['id'];

    /* Un admin ne peut modifier que lui-même */
    if ($estAdmin && $cibleId !== (int)$adminCourant['id']) {
        header('Location: ' . BASE_URL . '/admin/utilisateurs.php');
        exit;
    }

    try {
        $stmt = db()->prepare("SELECT * FROM users WHERE id=?");
        $stmt->execute([$cibleId]);
        $found = $stmt->fetch();
        if ($found) { $item = $found; $action = 'form'; }
    } catch (Throwable $e) {}
} elseif ($action === 'nouveau') {
    $action = 'form';
}

/* ── Un admin n'a pas accès au formulaire "nouveau" pour super_admin ─ */
// (déjà géré par $rolesDisponibles)

$pageTitle = match($action) {
    'form'  => $item['id'] ? "Modifier l'utilisateur" : 'Nouvel utilisateur',
    default => 'Utilisateurs'
};

require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">✅ Utilisateur enregistré avec succès.</div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success">🗑️ Utilisateur supprimé.</div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error"><?= e($erreur) ?></div>
<?php endif; ?>

<!-- ==================== BANDEAU INFO RÔLES ==================== -->
<?php if ($estAdmin): ?>
<div class="alert" style="background:#eff6ff;border-left:4px solid #3b82f6;color:#1e3a5f;margin-bottom:18px;font-size:.88rem;">
    ℹ️ <strong>Mode Administrateur :</strong> Vous pouvez créer des comptes <em>Administrateur</em> et <em>Rédacteur</em>.
    Seul le <strong>Super Administrateur</strong> peut supprimer des comptes ou créer un Super Administrateur.
</div>
<?php endif; ?>

<?php if ($action === 'form'): ?>
<!-- ==================== FORMULAIRE ==================== -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $item['id'] ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur' ?></h3>
        <a href="<?= BASE_URL ?>/admin/utilisateurs.php" class="btn btn-ghost btn-sm">← Retour</a>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <div class="form-row">
            <div class="form-group">
                <label for="nom">Nom complet <span style="color:red">*</span></label>
                <input type="text" id="nom" name="nom" class="form-control" required
                       value="<?= e($item['nom']) ?>" placeholder="Prénom Nom">
            </div>
            <div class="form-group">
                <label for="email">Adresse e-mail <span style="color:red">*</span></label>
                <input type="email" id="email" name="email" class="form-control" required
                       value="<?= e($item['email']) ?>" placeholder="exemple@enerca.cf">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="role">Rôle <span style="color:red">*</span></label>
                <?php
                /* Un admin ne peut pas changer son propre rôle */
                $roleVerrouille = $estAdmin && $item['id'] === (int)$adminCourant['id'];
                ?>
                <?php if ($roleVerrouille): ?>
                    <input type="text" class="form-control" value="Administrateur" readonly
                           style="background:#f1f5f9;cursor:not-allowed;">
                    <input type="hidden" name="role" value="admin">
                    <small style="color:#64748b;">Votre propre rôle ne peut pas être modifié.</small>
                <?php else: ?>
                    <select id="role" name="role" class="form-control" required>
                        <?php foreach ($rolesDisponibles as $k => $l): ?>
                            <option value="<?= $k ?>" <?= ($item['role'] === $k) ? 'selected' : '' ?>>
                                <?= e($l) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($estAdmin): ?>
                        <small style="color:#64748b;">Les rôles disponibles sont limités à votre niveau de permission.</small>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="mot_de_passe">
                    <?= $item['id'] ? 'Nouveau mot de passe <small style="font-weight:400">(laisser vide pour ne pas changer)</small>' : 'Mot de passe initial <span style="color:red">*</span>' ?>
                </label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                       minlength="10" <?= $item['id'] ? '' : 'required' ?>
                       placeholder="Minimum 10 caractères"
                       oninput="verifierConfirmation()">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="mot_de_passe_confirm">
                    <?= $item['id'] ? 'Confirmer le nouveau mot de passe' : 'Confirmer le mot de passe <span style="color:red">*</span>' ?>
                </label>
                <input type="password" id="mot_de_passe_confirm" name="mot_de_passe_confirm" class="form-control"
                       minlength="10" <?= $item['id'] ? '' : 'required' ?>
                       placeholder="Retapez le mot de passe"
                       oninput="verifierConfirmation()">
                <p id="mdp-feedback" style="font-size:.82rem;margin-top:5px;display:none;"></p>
            </div>
        </div>

        <?php if ($estSuperAdmin): ?>
        <label style="display:flex;align-items:center;gap:8px;font-weight:500;margin-bottom:18px;">
            <input type="checkbox" name="actif" value="1" <?= (int)$item['actif'] === 1 ? 'checked' : '' ?>>
            Compte actif
        </label>
        <?php else: ?>
        <input type="hidden" name="actif" value="1">
        <?php endif; ?>

        <div style="display:flex;gap:10px;">
            <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/utilisateurs.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>

<?php else: /* ==================== LISTE ==================== */ ?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Comptes back-office</h3>
        <!-- Bouton visible pour super_admin et admin -->
        <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouvel utilisateur</a>
    </div>

    <?php
    $liste = [];
    try {
        $liste = db()->query("SELECT * FROM users ORDER BY
            FIELD(role,'super_admin','admin','redacteur'), nom ASC")->fetchAll();
    } catch (Throwable $e) {
        // Fallback si FIELD() non supporté
        try { $liste = db()->query("SELECT * FROM users ORDER BY nom ASC")->fetchAll(); } catch (Throwable $e2) {}
    }

    $labelRoles = [
        'super_admin' => ['label' => 'Super Admin',   'color' => '#7c3aed', 'bg' => '#ede9fe'],
        'admin'       => ['label' => 'Administrateur', 'color' => '#1d4ed8', 'bg' => '#dbeafe'],
        'redacteur'   => ['label' => 'Rédacteur',      'color' => '#065f46', 'bg' => '#d1fae5'],
    ];
    ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Nom</th>
                <th>E-mail</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($liste)): ?>
            <tr><td colspan="5" style="text-align:center;padding:24px;color:#888;">Aucun utilisateur enregistré.</td></tr>
        <?php else: foreach ($liste as $u):
            $rl     = $labelRoles[$u['role']] ?? ['label' => $u['role'], 'color' => '#444', 'bg' => '#eee'];
            $estMoi = (int)$u['id'] === (int)$adminCourant['id'];
        ?>
            <tr <?= $estMoi ? 'style="background:#fffbeb;"' : '' ?>>
                <td>
                    <strong><?= e($u['nom']) ?></strong>
                    <?php if ($estMoi): ?>
                        <span style="font-size:.72rem;background:#fef3c7;color:#92400e;padding:2px 6px;border-radius:4px;margin-left:4px;">Vous</span>
                    <?php endif; ?>
                </td>
                <td style="color:#555;"><?= e($u['email']) ?></td>
                <td>
                    <span style="background:<?= $rl['bg'] ?>;color:<?= $rl['color'] ?>;padding:3px 10px;border-radius:20px;font-size:.78rem;font-weight:700;">
                        <?= e($rl['label']) ?>
                    </span>
                </td>
                <td>
                    <?= $u['actif']
                        ? '<span class="badge badge-service" style="font-size:.75rem;">Actif</span>'
                        : '<span class="badge badge-confirm" style="font-size:.75rem;">Inactif</span>' ?>
                </td>
                <td>
                    <div class="action-icons">
                        <?php
                        /*
                         * Règles d'affichage des boutons :
                         * - super_admin : Modifier tout le monde, Supprimer tout sauf lui-même
                         * - admin       : Modifier seulement lui-même, PAS de bouton Supprimer
                         * - redacteur   : n'accède pas à cette page
                         */
                        $peutModifier  = $estSuperAdmin || ($estAdmin && $estMoi);
                        $peutSupprimer = $estSuperAdmin && !$estMoi;
                        ?>

                        <?php if ($peutModifier): ?>
                            <a href="?action=modifier&id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-ghost">✏️ Modifier</a>
                        <?php endif; ?>

                        <?php if ($peutSupprimer): ?>
                            <form method="post" style="display:inline;"
                                  onsubmit="return confirm('Supprimer définitivement <?= e(addslashes($u['nom'])) ?> ?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="supprimer">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-sm"
                                        style="background:#fee2e2;color:#dc2626;border:1px solid #fca5a5;">
                                    🗑 Supprimer
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if (!$peutModifier && !$peutSupprimer): ?>
                            <span style="color:#aaa;font-size:.82rem;">—</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Légende des permissions -->
<div style="margin-top:20px;padding:16px 20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:.83rem;color:#475569;">
    <strong style="display:block;margin-bottom:8px;color:#1e293b;">🔐 Récapitulatif des permissions :</strong>
    <ul style="padding-left:18px;margin:0;line-height:1.9;">
        <li><strong style="color:#7c3aed;">Super Administrateur</strong> : accès complet — peut créer, modifier et supprimer tout compte (sauf le sien)</li>
        <li><strong style="color:#1d4ed8;">Administrateur</strong> : peut créer des comptes Admin ou Rédacteur — peut modifier son propre profil uniquement — ne peut pas supprimer de compte</li>
        <li><strong style="color:#065f46;">Rédacteur</strong> : accès limité aux messages de contact uniquement (lecture + réponse par e-mail)</li>
    </ul>
</div>

<?php endif; ?>

<script>
function verifierConfirmation() {
    const mdp     = document.getElementById('mot_de_passe');
    const conf    = document.getElementById('mot_de_passe_confirm');
    const feedback = document.getElementById('mdp-feedback');
    const btn     = document.querySelector('button[type="submit"]');

    if (!mdp || !conf || !feedback) return;

    const v1 = mdp.value;
    const v2 = conf.value;

    /* Rien à afficher si les deux champs sont vides */
    if (v1 === '' && v2 === '') {
        feedback.style.display = 'none';
        conf.style.borderColor = '';
        if (btn) btn.disabled = false;
        return;
    }

    if (v2 === '') {
        feedback.style.display = 'none';
        conf.style.borderColor = '';
        return;
    }

    if (v1 !== v2) {
        feedback.textContent   = '⚠️ Mots de passe différents.';
        feedback.style.color   = '#dc2626';
        feedback.style.display = 'block';
        conf.style.borderColor = '#dc2626';
        if (btn) btn.disabled  = true;
    } else {
        feedback.textContent   = '✅ Mots de passe identiques.';
        feedback.style.color   = '#16a34a';
        feedback.style.display = 'block';
        conf.style.borderColor = '#16a34a';
        if (btn) btn.disabled  = false;
    }
}
</script>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
