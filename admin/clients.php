<?php
/**
 * ENERCA — Gestion des clients (abonnés)
 * CRUD complet : liste, création, modification, réinitialisation mot de passe, désactivation/suppression.
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';

/* Rédacteur → accès refusé */
if (($adminCourant['role'] ?? '') === 'redacteur') {
    header('Location: ' . BASE_URL . '/admin/messages.php'); exit;
}

$activeMenu = 'clients';

/* ------------------------------------------------------------------ *
 * Seuls super_admin et admin peuvent gérer les clients.               *
 * ------------------------------------------------------------------ */
$rolesGestion = ['super_admin', 'admin'];
if (!in_array($adminCourant['role'], $rolesGestion, true)) {
    http_response_code(403);
    $pageTitle = 'Accès refusé';
    require_once __DIR__ . '/inc_layout_top.php';
    echo '<div class="alert alert-error">Votre rôle ne permet pas de gérer les clients.</div>';
    require_once __DIR__ . '/inc_layout_bottom.php';
    exit;
}

/* ------------------------------------------------------------------ *
 * Génère un numéro client unique  CLI-AAAA-XXXXX                     *
 * ------------------------------------------------------------------ */
function generer_numero_client(): string
{
    $annee = date('Y');
    do {
        $num = 'CLI-' . $annee . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $stmt = db()->prepare("SELECT id FROM clients WHERE numero_client = ? LIMIT 1");
        $stmt->execute([$num]);
    } while ($stmt->fetch());
    return $num;
}

$erreur  = null;
$action  = $_GET['action'] ?? 'liste';
$success = $_GET['success'] ?? null;

/* ================================================================== *
 *  POST — enregistrer (créer ou modifier)                             *
 * ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();

    $id        = (int)($_POST['id'] ?? 0);
    $nom       = trim($_POST['nom']       ?? '');
    $prenom    = trim($_POST['prenom']    ?? '');
    $email     = trim($_POST['email']     ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $quartier  = trim($_POST['quartier']  ?? '');
    $ville     = trim($_POST['ville']     ?? 'Bangui');
    $adresse   = trim($_POST['adresse']   ?? '');
    $solde     = (float)str_replace(' ', '', $_POST['solde'] ?? '0');
    $actif     = isset($_POST['actif']) ? 1 : 0;
    $mdp       = $_POST['mot_de_passe'] ?? '';

    // Validation minimale
    if ($nom === '' || $prenom === '') {
        $erreur = "Le nom et le prénom sont obligatoires.";
        $action = $id ? 'modifier' : 'nouveau';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "L'adresse e-mail n'est pas valide.";
        $action = $id ? 'modifier' : 'nouveau';
    } elseif (!$id && strlen($mdp) < 8) {
        $erreur = "Le mot de passe initial doit contenir au moins 8 caractères.";
        $action = 'nouveau';
    } else {
        try {
            if ($id) {
                /* --- Modification --- */
                if ($mdp !== '') {
                    if (strlen($mdp) < 8) {
                        $erreur = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
                        $action = 'modifier';
                    } else {
                        $stmt = db()->prepare(
                            "UPDATE clients SET nom=?, prenom=?, email=?, telephone=?, quartier=?, ville=?,
                             adresse=?, solde=?, actif=?, mot_de_passe=? WHERE id=?"
                        );
                        $stmt->execute([$nom, $prenom, $email ?: null, $telephone ?: null,
                            $quartier ?: null, $ville, $adresse ?: null,
                            $solde, $actif, password_hash($mdp, PASSWORD_DEFAULT), $id]);
                    }
                } else {
                    $stmt = db()->prepare(
                        "UPDATE clients SET nom=?, prenom=?, email=?, telephone=?, quartier=?, ville=?,
                         adresse=?, solde=?, actif=? WHERE id=?"
                    );
                    $stmt->execute([$nom, $prenom, $email ?: null, $telephone ?: null,
                        $quartier ?: null, $ville, $adresse ?: null, $solde, $actif, $id]);
                }
            } else {
                /* --- Création --- */
                $numero = generer_numero_client();
                $stmt = db()->prepare(
                    "INSERT INTO clients (numero_client, nom, prenom, email, telephone, quartier, ville,
                     adresse, solde, actif, mot_de_passe)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)"
                );
                $stmt->execute([$numero, $nom, $prenom, $email ?: null, $telephone ?: null,
                    $quartier ?: null, $ville, $adresse ?: null,
                    $solde, $actif, password_hash($mdp, PASSWORD_DEFAULT)]);
            }
            if (!$erreur) {
                journaliser('client_enregistre', $adminCourant['id']);
                header('Location: ' . BASE_URL . '/admin/clients.php?success=enregistre'); exit;
            }
        } catch (Throwable $e) {
            $erreur = "Enregistrement impossible (l'e-mail est peut-être déjà utilisé). " . $e->getMessage();
            $action = $id ? 'modifier' : 'nouveau';
        }
    }
}

/* ================================================================== *
 *  POST — basculer actif/inactif                                      *
 * ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'basculer_actif') {
    csrf_verify();
    $idCible  = (int)$_POST['id'];
    $nouvelEtat = (int)$_POST['nouvel_etat'];
    try {
        db()->prepare("UPDATE clients SET actif=? WHERE id=?")->execute([$nouvelEtat, $idCible]);
        journaliser('client_statut_bascule', $adminCourant['id'], $idCible);
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/clients.php?success=statut'); exit;
}

/* ================================================================== *
 *  POST — supprimer                                                   *
 * ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    $idSuppr = (int)$_POST['id'];
    try {
        db()->prepare("DELETE FROM clients WHERE id=?")->execute([$idSuppr]);
        journaliser('client_supprime', $adminCourant['id'], $idSuppr);
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/clients.php?success=supprime'); exit;
}

/* ================================================================== *
 *  POST — réinitialiser le mot de passe                               *
 * ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'reset_mdp') {
    csrf_verify();
    $idReset = (int)$_POST['id'];
    // Génère un mot de passe temporaire lisible
    $mdpTemp = implode('-', [
        strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
        strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
    ]);
    try {
        db()->prepare("UPDATE clients SET mot_de_passe=?, tentatives_echouees=0, verrouille_jusqua=NULL WHERE id=?")
           ->execute([password_hash($mdpTemp, PASSWORD_DEFAULT), $idReset]);
        journaliser('client_reset_mdp', $adminCourant['id'], $idReset);
        header('Location: ' . BASE_URL . '/admin/clients.php?success=reset&mdp=' . urlencode($mdpTemp)); exit;
    } catch (Throwable $e) {
        header('Location: ' . BASE_URL . '/admin/clients.php?err=reset'); exit;
    }
}

/* ================================================================== *
 *  Chargement du formulaire modifier                                  *
 * ================================================================== */
$item = [
    'id' => 0, 'numero_client' => '', 'nom' => '', 'prenom' => '',
    'email' => '', 'telephone' => '', 'quartier' => '', 'ville' => 'Bangui',
    'adresse' => '', 'solde' => '0', 'actif' => 1,
];
if ($action === 'modifier' && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM clients WHERE id=?");
        $stmt->execute([(int)$_GET['id']]);
        $found = $stmt->fetch();
        if ($found) $item = $found;
        else $action = 'liste';
    } catch (Throwable $e) { $action = 'liste'; }
}

/* ================================================================== *
 *  Recherche / pagination (liste)                                     *
 * ================================================================== */
$recherche   = trim($_GET['q'] ?? '');
$pageNum     = max(1, (int)($_GET['p'] ?? 1));
$parPage     = 20;
$offset      = ($pageNum - 1) * $parPage;
$totalClients = 0;
$listeClients = [];

if ($action === 'liste') {
    try {
        $whereClause = '';
        $params      = [];
        if ($recherche !== '') {
            $whereClause = "WHERE (numero_client LIKE ? OR nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR telephone LIKE ?)";
            $like        = '%' . $recherche . '%';
            $params      = [$like, $like, $like, $like, $like];
        }
        $totalClients = (int)db()->prepare("SELECT COUNT(*) FROM clients $whereClause")
                                  ->execute($params) ? db()->prepare("SELECT COUNT(*) FROM clients $whereClause")->execute($params) : 0;
        // Récupérer le vrai total
        $stmtCount = db()->prepare("SELECT COUNT(*) FROM clients $whereClause");
        $stmtCount->execute($params);
        $totalClients = (int)$stmtCount->fetchColumn();

        $stmtList = db()->prepare(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM factures   WHERE client_id = c.id) AS nb_factures,
                    (SELECT COUNT(*) FROM factures   WHERE client_id = c.id AND statut = 'impayee') AS nb_impayees,
                    (SELECT COUNT(*) FROM factures   WHERE client_id = c.id AND statut = 'en_retard') AS nb_retard
             FROM clients c $whereClause
             ORDER BY c.created_at DESC
             LIMIT $parPage OFFSET $offset"
        );
        $stmtList->execute($params);
        $listeClients = $stmtList->fetchAll();
    } catch (Throwable $e) { $listeClients = []; }
}

$totalPages = $totalClients > 0 ? (int)ceil($totalClients / $parPage) : 1;

/* Titre de la page */
$titresActions = [
    'liste'    => 'Clients',
    'nouveau'  => 'Nouveau client',
    'modifier' => 'Modifier le client — ' . e($item['prenom'] . ' ' . $item['nom']),
];
$pageTitle = $titresActions[$action] ?? 'Clients';

require_once __DIR__ . '/inc_layout_top.php';
?>

<?php /* ── Messages flash ─────────────────────────────────────── */ ?>
<?php if ($success === 'enregistre'): ?>
    <div class="alert alert-success">✔ Client enregistré avec succès.</div>
<?php elseif ($success === 'statut'): ?>
    <div class="alert alert-success">✔ Statut du client mis à jour.</div>
<?php elseif ($success === 'supprime'): ?>
    <div class="alert alert-success">✔ Client supprimé.</div>
<?php elseif ($success === 'reset' && !empty($_GET['mdp'])): ?>
    <div class="alert alert-success" style="font-family:var(--font-data);">
        ✔ Mot de passe réinitialisé. Nouveau mot de passe temporaire :
        <strong style="font-size:1.1rem;letter-spacing:0.05em;"><?= e($_GET['mdp']) ?></strong>
        <br><small>Communiquez ce code au client et invitez-le à le changer dès la première connexion.</small>
    </div>
<?php elseif (isset($_GET['err'])): ?>
    <div class="alert alert-error">Une erreur est survenue.</div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error"><?= e($erreur) ?></div>
<?php endif; ?>

<?php /* ================================================================ *
       *  FORMULAIRE  (nouveau / modifier)                                *
       * ================================================================ */ ?>
<?php if ($action === 'nouveau' || $action === 'modifier'): ?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $action === 'nouveau' ? 'Nouveau client' : 'Modifier le client' ?></h3>
        <a href="<?= BASE_URL ?>/admin/clients.php" class="btn btn-ghost btn-sm">← Retour à la liste</a>
    </div>

    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <?php if ($item['id']): ?>
        <div class="form-group">
            <label>Numéro client</label>
            <input type="text" class="form-control" value="<?= e($item['numero_client']) ?>" disabled style="background:var(--bg-alt);color:var(--gray-600);font-family:var(--font-data);">
        </div>
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label>Prénom <span style="color:var(--danger)">*</span></label>
                <input type="text" name="prenom" class="form-control" required
                       value="<?= e($item['prenom']) ?>" placeholder="Jean">
            </div>
            <div class="form-group">
                <label>Nom <span style="color:var(--danger)">*</span></label>
                <input type="text" name="nom" class="form-control" required
                       value="<?= e($item['nom']) ?>" placeholder="BINGUELE">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>E-mail</label>
                <input type="email" name="email" class="form-control"
                       value="<?= e($item['email'] ?? '') ?>" placeholder="jean@exemple.cf">
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="tel" name="telephone" class="form-control"
                       value="<?= e($item['telephone'] ?? '') ?>" placeholder="+236 70 00 00 00">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Quartier</label>
                <input type="text" name="quartier" class="form-control"
                       value="<?= e($item['quartier'] ?? '') ?>" placeholder="Kilomètre 5">
            </div>
            <div class="form-group">
                <label>Ville</label>
                <input type="text" name="ville" class="form-control"
                       value="<?= e($item['ville'] ?? 'Bangui') ?>" placeholder="Bangui">
            </div>
        </div>

        <div class="form-group">
            <label>Adresse complète</label>
            <textarea name="adresse" class="form-control" rows="2"
                      placeholder="Rue, numéro, repère..."><?= e($item['adresse'] ?? '') ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Solde (FCFA)</label>
                <input type="number" name="solde" class="form-control" step="1" min="0"
                       value="<?= (float)$item['solde'] ?>">
                <span class="form-hint">Solde créditeur du compte client.</span>
            </div>
            <div class="form-group">
                <label><?= $item['id'] ? 'Nouveau mot de passe (laisser vide pour ne pas changer)' : 'Mot de passe initial <span style="color:var(--danger)">*</span>' ?></label>
                <input type="password" name="mot_de_passe" class="form-control"
                       minlength="8" <?= $item['id'] ? '' : 'required' ?>
                       placeholder="Minimum 8 caractères" autocomplete="new-password">
            </div>
        </div>

        <label style="display:flex;align-items:center;gap:8px;font-weight:500;margin-bottom:22px;cursor:pointer;">
            <input type="checkbox" name="actif" value="1" <?= (int)($item['actif'] ?? 1) === 1 ? 'checked' : '' ?>>
            Compte actif (le client peut se connecter)
        </label>

        <div class="flex gap-8">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/clients.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>

<?php /* ================================================================ *
       *  LISTE                                                           *
       * ================================================================ */ ?>
<?php else: ?>

<?php /* -- Statistiques rapides -- */ ?>
<?php
$stats = ['total' => 0, 'actifs' => 0, 'inactifs' => 0, 'impayees' => 0];
try {
    $row = db()->query(
        "SELECT
            COUNT(*) AS total,
            SUM(actif = 1) AS actifs,
            SUM(actif = 0) AS inactifs,
            (SELECT COUNT(*) FROM factures WHERE statut IN ('impayee','en_retard')) AS impayees
         FROM clients"
    )->fetch();
    if ($row) $stats = $row;
} catch (Throwable $e) {}
?>
<div class="stat-row" style="margin-bottom:24px;">
    <div class="stat-box">
        <div class="value"><?= number_format((int)$stats['total']) ?></div>
        <div class="label">Clients total</div>
    </div>
    <div class="stat-box">
        <div class="value" style="color:var(--success);"><?= number_format((int)$stats['actifs']) ?></div>
        <div class="label">Comptes actifs</div>
    </div>
    <div class="stat-box">
        <div class="value" style="color:var(--gray-400);"><?= number_format((int)$stats['inactifs']) ?></div>
        <div class="label">Comptes inactifs</div>
    </div>
    <div class="stat-box">
        <div class="value" style="color:var(--danger);"><?= number_format((int)$stats['impayees']) ?></div>
        <div class="label">Factures impayées / en retard</div>
    </div>
</div>

<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">
            Clients
            <?php if ($recherche !== ''): ?>
                <span style="font-size:0.85rem;color:var(--gray-400);font-weight:400;">— recherche : « <?= e($recherche) ?> »</span>
            <?php endif; ?>
        </h3>
        <div class="flex gap-8">
            <form method="get" style="display:flex;gap:8px;align-items:center;">
                <input type="search" name="q" class="form-control" style="width:220px;padding:8px 12px;"
                       value="<?= e($recherche) ?>" placeholder="Nom, n° client, e-mail…">
                <button type="submit" class="btn btn-sm btn-ghost">Chercher</button>
                <?php if ($recherche !== ''): ?>
                    <a href="<?= BASE_URL ?>/admin/clients.php" class="btn btn-sm btn-ghost">✕</a>
                <?php endif; ?>
            </form>
            <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouveau client</a>
        </div>
    </div>

    <?php if (empty($listeClients)): ?>
        <p style="color:var(--gray-400);padding:24px 0;">
            <?= $recherche !== '' ? 'Aucun client ne correspond à cette recherche.' : 'Aucun client enregistré pour le moment.' ?>
        </p>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table class="data-table">
        <thead>
            <tr>
                <th>N° client</th>
                <th>Nom / Prénom</th>
                <th>Contact</th>
                <th>Ville</th>
                <th>Solde</th>
                <th>Factures</th>
                <th>Statut</th>
                <th>Inscrit le</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($listeClients as $c): ?>
            <tr>
                <td style="font-family:var(--font-data);font-size:0.82rem;white-space:nowrap;">
                    <?= e($c['numero_client']) ?>
                </td>
                <td>
                    <strong><?= e($c['nom']) ?></strong> <?= e($c['prenom']) ?>
                </td>
                <td style="font-size:0.85rem;color:var(--gray-600);">
                    <?php if ($c['email']): ?>
                        <div><?= e($c['email']) ?></div>
                    <?php endif; ?>
                    <?php if ($c['telephone']): ?>
                        <div><?= e($c['telephone']) ?></div>
                    <?php endif; ?>
                </td>
                <td style="font-size:0.85rem;"><?= e($c['ville'] ?? '—') ?><?= $c['quartier'] ? '<br><span style="color:var(--gray-400);font-size:0.78rem;">' . e($c['quartier']) . '</span>' : '' ?></td>
                <td style="font-family:var(--font-data);font-size:0.88rem;white-space:nowrap;">
                    <?= number_format((float)$c['solde'], 0, ',', ' ') ?> FCFA
                </td>
                <td style="font-size:0.83rem;">
                    <span title="Total factures"><?= (int)$c['nb_factures'] ?> facture<?= $c['nb_factures'] != 1 ? 's' : '' ?></span>
                    <?php if ((int)$c['nb_retard'] > 0): ?>
                        <br><span class="badge badge-construction"><?= (int)$c['nb_retard'] ?> en retard</span>
                    <?php elseif ((int)$c['nb_impayees'] > 0): ?>
                        <br><span class="badge badge-confirm"><?= (int)$c['nb_impayees'] ?> impayée<?= $c['nb_impayees'] != 1 ? 's' : '' ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($c['actif']): ?>
                        <span class="badge badge-service">Actif</span>
                    <?php else: ?>
                        <span class="badge badge-confirm">Inactif</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:0.82rem;color:var(--gray-400);white-space:nowrap;">
                    <?= date('d/m/Y', strtotime($c['created_at'])) ?>
                </td>
                <td>
                    <div class="action-icons">
                        <a href="?action=modifier&id=<?= (int)$c['id'] ?>" title="Modifier">✏️</a>

                        <?php /* Basculer actif/inactif */ ?>
                        <form method="post" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="basculer_actif">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <input type="hidden" name="nouvel_etat" value="<?= $c['actif'] ? '0' : '1' ?>">
                            <button type="submit" class="<?= $c['actif'] ? 'danger' : '' ?>"
                                    title="<?= $c['actif'] ? 'Désactiver le compte' : 'Réactiver le compte' ?>">
                                <?= $c['actif'] ? '🔒' : '🔓' ?>
                            </button>
                        </form>

                        <?php /* Réinitialiser mot de passe */ ?>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Réinitialiser le mot de passe de ce client ?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="reset_mdp">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button type="submit" title="Réinitialiser le mot de passe">🔑</button>
                        </form>

                        <?php /* Supprimer */ ?>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Supprimer définitivement ce client et toutes ses données (factures, paiements, tickets) ?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button type="submit" class="danger" title="Supprimer">🗑️</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php /* -- Pagination -- */ ?>
    <?php if ($totalPages > 1): ?>
    <div style="display:flex;align-items:center;gap:8px;margin-top:20px;flex-wrap:wrap;">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?p=<?= $i ?><?= $recherche !== '' ? '&q=' . urlencode($recherche) : '' ?>"
               class="btn btn-sm <?= $i === $pageNum ? 'btn-primary' : 'btn-ghost' ?>"
               style="min-width:36px;"><?= $i ?></a>
        <?php endfor; ?>
        <span style="font-size:0.82rem;color:var(--gray-400);">
            <?= number_format($totalClients) ?> client<?= $totalClients != 1 ? 's' : '' ?> au total
        </span>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
