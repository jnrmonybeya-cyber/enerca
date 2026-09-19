<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';

$activeMenu = 'statistiques';
$pageTitle  = 'Chiffres clés';

$erreur = null;
$succes = null;

/* ================================================================
   POST — Supprimer
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    try {
        db()->prepare("DELETE FROM statistiques WHERE id = ?")->execute([(int)$_POST['id']]);
        journaliser('stat_supprimee', $adminCourant['id']);
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/statistiques.php');
    exit;
}

/* ================================================================
   POST — Enregistrer (créer ou modifier)
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();
    $id      = (int)($_POST['id'] ?? 0);
    $libelle = trim($_POST['libelle']     ?? '');
    $valeur  = trim($_POST['valeur']      ?? '');
    $unite   = trim($_POST['unite']       ?? '');
    $icone   = trim($_POST['icone']       ?? '');
    $desc    = trim($_POST['description'] ?? '');
    $ordre   = max(0, (int)($_POST['ordre'] ?? 0));
    $actif   = isset($_POST['actif']) ? 1 : 0;

    if ($libelle === '' || $valeur === '') {
        $erreur = "Le libellé et la valeur sont obligatoires.";
    } else {
        try {
            if ($id) {
                db()->prepare(
                    "UPDATE statistiques SET libelle=?,valeur=?,unite=?,icone=?,description=?,ordre=?,actif=? WHERE id=?"
                )->execute([$libelle, $valeur, $unite, $icone, $desc, $ordre, $actif, $id]);
                journaliser('stat_modifiee', $adminCourant['id'], $libelle);
            } else {
                db()->prepare(
                    "INSERT INTO statistiques (libelle,valeur,unite,icone,description,ordre,actif) VALUES (?,?,?,?,?,?,?)"
                )->execute([$libelle, $valeur, $unite, $icone, $desc, $ordre, $actif]);
                journaliser('stat_creee', $adminCourant['id'], $libelle);
            }
            header('Location: ' . BASE_URL . '/admin/statistiques.php?success=1');
            exit;
        } catch (Throwable $e) {
            $erreur = "Enregistrement impossible : " . $e->getMessage();
        }
    }
}

/* ================================================================
   Charger pour édition
   ================================================================ */
$action = $_GET['action'] ?? 'liste';
$item   = ['id' => 0, 'libelle' => '', 'valeur' => '', 'unite' => '', 'icone' => '📊', 'description' => '', 'ordre' => 0, 'actif' => 1];

if ($action === 'modifier' && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM statistiques WHERE id = ?");
        $stmt->execute([(int)$_GET['id']]);
        $found = $stmt->fetch();
        if ($found) { $item = $found; $action = 'form'; }
    } catch (Throwable $e) {}
} elseif ($action === 'nouveau') {
    $action = 'form';
}

$pageTitle = match($action) {
    'form'  => $item['id'] ? 'Modifier la statistique' : 'Nouvelle statistique',
    default => 'Chiffres clés',
};

require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">✅ Statistique enregistrée avec succès.</div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error"><?= e($erreur) ?></div>
<?php endif; ?>

<?php if ($action === 'form'): ?>
<!-- ==================== FORMULAIRE ==================== -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $item['id'] ? 'Modifier la statistique' : 'Nouvelle statistique' ?></h3>
        <a href="<?= BASE_URL ?>/admin/statistiques.php" class="btn btn-ghost btn-sm">← Retour</a>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <div class="form-row">
            <div class="form-group">
                <label for="libelle">Libellé <span style="color:red">*</span></label>
                <input type="text" id="libelle" name="libelle" class="form-control" required
                       value="<?= e($item['libelle']) ?>" placeholder="Ex : Abonnés actifs">
            </div>
            <div class="form-group">
                <label for="valeur">Valeur <span style="color:red">*</span></label>
                <input type="text" id="valeur" name="valeur" class="form-control" required
                       value="<?= e($item['valeur']) ?>" placeholder="Ex : 42 000">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="unite">Unité</label>
                <input type="text" id="unite" name="unite" class="form-control"
                       value="<?= e($item['unite']) ?>" placeholder="Ex : MW, km, %">
            </div>
            <div class="form-group">
                <label for="icone">Icône (emoji)</label>
                <input type="text" id="icone" name="icone" class="form-control"
                       value="<?= e($item['icone']) ?>" placeholder="📊">
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control" rows="3"
                      placeholder="Contexte ou précision sur ce chiffre…"><?= e($item['description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="ordre">Ordre d'affichage</label>
                <input type="number" id="ordre" name="ordre" class="form-control" min="0"
                       value="<?= (int)$item['ordre'] ?>">
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:4px;">
                <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
                    <input type="checkbox" name="actif" value="1" <?= (int)$item['actif'] === 1 ? 'checked' : '' ?>>
                    Visible sur le site
                </label>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:8px;">
            <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/statistiques.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>

<?php else: /* ==================== LISTE ==================== */ ?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Chiffres clés</h3>
        <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouveau chiffre</a>
    </div>

    <?php
    $liste = [];
    try {
        $liste = db()->query("SELECT * FROM statistiques ORDER BY ordre ASC, libelle ASC")->fetchAll();
    } catch (Throwable $e) {}
    ?>

    <?php if (empty($liste)): ?>
        <p style="color:var(--gray-400);padding:20px 0;">Aucune statistique enregistrée pour le moment.</p>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Icône</th>
                <th>Libellé</th>
                <th>Valeur</th>
                <th>Unité</th>
                <th>Ordre</th>
                <th>Visible</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($liste as $s): ?>
            <tr>
                <td style="font-size:1.4rem;text-align:center;"><?= e($s['icone'] ?? '📊') ?></td>
                <td><strong><?= e($s['libelle']) ?></strong>
                    <?php if (!empty($s['description'])): ?>
                        <br><small style="color:var(--gray-400);"><?= e(mb_strimwidth($s['description'], 0, 60, '…')) ?></small>
                    <?php endif; ?>
                </td>
                <td style="font-family:var(--font-data);font-weight:700;"><?= e($s['valeur']) ?></td>
                <td style="color:var(--gray-500);"><?= e($s['unite'] ?? '—') ?></td>
                <td style="text-align:center;"><?= (int)$s['ordre'] ?></td>
                <td style="text-align:center;">
                    <?= $s['actif']
                        ? '<span class="badge badge-service" style="font-size:.75rem;">Oui</span>'
                        : '<span style="color:var(--gray-400);font-size:.82rem;">Non</span>' ?>
                </td>
                <td>
                    <div class="action-icons">
                        <a href="?action=modifier&id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-ghost">✏️ Modifier</a>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Supprimer cette statistique ?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button type="submit" class="btn btn-sm"
                                    style="background:#fee2e2;color:#dc2626;border:1px solid #fca5a5;">
                                🗑 Supprimer
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
