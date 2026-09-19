<?php
/**
 * ENERCA — Admin : Gestion des métiers / pôles d'activité
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'metiers';
$pageTitle  = 'Nos métiers';

$erreur = $succes = null;
$action = $_GET['action'] ?? 'liste';

/* ================================================================
   Helpers
   ================================================================ */
function slugifyMetier(string $t): string {
    $t = iconv('UTF-8', 'ASCII//TRANSLIT', $t) ?: $t;
    return trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $t)), '-');
}

/* ================================================================
   POST
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $formAction = $_POST['form_action'] ?? '';

    /* ---- Supprimer ---- */
    if ($formAction === 'supprimer') {
        try {
            db()->prepare("DELETE FROM metiers WHERE id = ?")->execute([(int)$_POST['id']]);
            journaliser('metier_supprime', $adminCourant['id']);
        } catch (Throwable $e) {}
        header('Location: ' . BASE_URL . '/admin/metiers.php');
        exit;
    }

    /* ---- Toggle actif ---- */
    if ($formAction === 'toggle') {
        try {
            db()->prepare("UPDATE metiers SET actif = 1 - actif WHERE id = ?")->execute([(int)$_POST['id']]);
        } catch (Throwable $e) {}
        header('Location: ' . BASE_URL . '/admin/metiers.php');
        exit;
    }

    /* ---- Enregistrer ---- */
    if ($formAction === 'enregistrer') {
        $id      = (int)($_POST['id'] ?? 0);
        $titre   = trim($_POST['titre']    ?? '');
        $icone   = trim($_POST['icone']    ?? '⚙️');
        $accroche= trim($_POST['accroche'] ?? '');
        $texte   = trim($_POST['texte']    ?? '');
        $ordre   = (int)($_POST['ordre']   ?? 0);
        $actif   = isset($_POST['actif']) ? 1 : 0;

        if ($titre === '' || $texte === '') {
            $erreur = "Le titre et le texte sont obligatoires.";
            $action = 'form';
        } else {
            try {
                if ($id) {
                    db()->prepare(
                        "UPDATE metiers SET titre=?,icone=?,accroche=?,texte=?,ordre=?,actif=? WHERE id=?"
                    )->execute([$titre, $icone, $accroche, $texte, $ordre, $actif, $id]);
                    journaliser('metier_modifie', $adminCourant['id']);
                } else {
                    $slug = slugifyMetier($titre);
                    db()->prepare(
                        "INSERT INTO metiers (slug,titre,icone,accroche,texte,ordre,actif) VALUES (?,?,?,?,?,?,?)"
                    )->execute([$slug, $titre, $icone, $accroche, $texte, $ordre, $actif]);
                    journaliser('metier_cree', $adminCourant['id']);
                }
                header('Location: ' . BASE_URL . '/admin/metiers.php?success=1');
                exit;
            } catch (Throwable $e) {
                $erreur = "Enregistrement impossible. Réessayez.";
                $action = 'form';
            }
        }
    }
}

/* ================================================================
   Charger pour édition
   ================================================================ */
$item = ['id'=>0,'titre'=>'','icone'=>'⚙️','accroche'=>'','texte'=>'','ordre'=>0,'actif'=>1];
if (($action === 'modifier') && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM metiers WHERE id=? LIMIT 1");
        $stmt->execute([(int)$_GET['id']]);
        $row = $stmt->fetch();
        if ($row) { $item = $row; $action = 'form'; }
    } catch (Throwable $e) {}
} elseif ($action === 'nouveau') {
    $action = 'form';
}

require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">Métier enregistré avec succès.</div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error"><?= e($erreur) ?></div>
<?php endif; ?>

<?php if ($action === 'form'): ?>
<!-- =================== FORMULAIRE =================== -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $item['id'] ? 'Modifier le métier' : 'Nouveau métier' ?></h3>
        <a href="<?= BASE_URL ?>/admin/metiers.php" class="btn btn-ghost btn-sm">← Retour</a>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <div class="form-row">
            <div class="form-group">
                <label for="titre">Titre du pôle <span style="color:red">*</span></label>
                <input type="text" id="titre" name="titre" class="form-control" required
                       placeholder="Ex : Production"
                       value="<?= e($item['titre']) ?>">
            </div>
            <div class="form-group">
                <label for="icone">Icône (emoji)</label>
                <input type="text" id="icone" name="icone" class="form-control"
                       style="max-width:100px;" placeholder="⚡"
                       value="<?= e($item['icone']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="accroche">Accroche courte</label>
            <input type="text" id="accroche" name="accroche" class="form-control"
                   placeholder="Ex : Hydroélectricité, solaire et thermique"
                   value="<?= e($item['accroche']) ?>">
            <small style="color:var(--gray-400)">Sous-titre affiché en eyebrow sous l'icône</small>
        </div>

        <div class="form-group">
            <label for="texte">Texte de présentation <span style="color:red">*</span></label>
            <textarea id="texte" name="texte" class="form-control"
                      style="min-height:200px;"
                      placeholder="Description du pôle d'activité…"><?= e($item['texte']) ?></textarea>
            <small style="color:var(--gray-400)">Séparez les paragraphes par une ligne vide (touche Entrée deux fois).</small>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="ordre">Ordre d'affichage</label>
                <input type="number" id="ordre" name="ordre" class="form-control"
                       min="0" max="99" style="max-width:120px;"
                       value="<?= (int)$item['ordre'] ?>">
                <small style="color:var(--gray-400)">1 = premier affiché</small>
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;">
                <label style="display:flex;align-items:center;gap:8px;font-weight:500;">
                    <input type="checkbox" name="actif" value="1"
                           <?= (int)$item['actif'] ? 'checked' : '' ?>>
                    Afficher sur le site
                </label>
            </div>
        </div>

        <div class="flex gap-8" style="margin-top:20px;">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/metiers.php" class="btn btn-ghost">Annuler</a>
            <?php if ($item['id']): ?>
            <a href="<?= BASE_URL ?>/pages/metiers.php#metier-<?= e($item['slug'] ?? '') ?>"
               target="_blank" class="btn btn-ghost btn-sm">👁 Voir sur le site</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php else: ?>
<!-- =================== LISTE =================== -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Pôles d'activité</h3>
        <div class="flex gap-8">
            <a href="<?= BASE_URL ?>/pages/metiers.php" target="_blank" class="btn btn-ghost btn-sm">👁 Voir la page</a>
            <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouveau métier</a>
        </div>
    </div>
    <p style="font-size:.85rem;color:var(--gray-500);margin-bottom:16px;">
        Ces blocs sont affichés sur la page <strong>«&nbsp;Nos métiers&nbsp;»</strong> et en aperçu sur l'accueil.
    </p>

    <?php
    $liste = [];
    try { $liste = db()->query("SELECT * FROM metiers ORDER BY ordre ASC, id ASC")->fetchAll(); }
    catch (Throwable $e) { $liste = []; }
    ?>

    <table class="data-table">
        <thead>
            <tr><th>Ordre</th><th>Icône</th><th>Titre</th><th>Accroche</th><th>Statut</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (empty($liste)): ?>
            <tr><td colspan="6">Aucun métier. <a href="?action=nouveau">En créer un</a>.</td></tr>
        <?php else: foreach ($liste as $m): ?>
            <tr style="<?= !$m['actif'] ? 'opacity:.5;' : '' ?>">
                <td style="font-family:var(--font-data);color:var(--gray-400);"><?= (int)$m['ordre'] ?></td>
                <td style="font-size:1.5rem;text-align:center;"><?= e($m['icone']) ?></td>
                <td><strong><?= e($m['titre']) ?></strong></td>
                <td style="color:var(--gray-500);font-size:.85rem;"><?= e($m['accroche']) ?></td>
                <td><?= $m['actif'] ? '<span class="badge badge-service">Visible</span>' : '<span class="badge badge-confirm">Masqué</span>' ?></td>
                <td>
                    <div class="action-icons">
                        <a href="?action=modifier&id=<?= (int)$m['id'] ?>">Modifier</a>
                        <form method="post" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit"><?= $m['actif'] ? 'Masquer' : 'Afficher' ?></button>
                        </form>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Supprimer ce métier ?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="danger">Supprimer</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
