<?php
/**
 * ENERCA — Admin : Gestion de la gouvernance (membres de direction)
 * CRUD complet + upload photo portrait
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'gouvernance';
$pageTitle  = 'Gouvernance';

$uploadDir  = __DIR__ . '/../assets/uploads/gouvernance/';
$uploadBase = BASE_URL . '/assets/uploads/gouvernance/';

/* Créer le dossier si nécessaire */
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
    file_put_contents($uploadDir . '.gitkeep', '');
}

/* ---- Upload helper ---- */
function uploadPhotoGouv(array $file, string $dir): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK)       return null;
    if ($file['size']  > 6 * 1024 * 1024)       return null;

    $exts  = ['jpg','jpeg','png','webp'];
    $mimes = ['image/jpeg','image/png','image/webp'];
    $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true)) return null;

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if (!in_array($finfo->file($file['tmp_name']), $mimes, true)) return null;
    if (@getimagesize($file['tmp_name']) === false) return null;

    $nom = 'gouv-' . bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($file['tmp_name'], $dir . $nom) ? $nom : null;
}

$erreur = null;
$action = $_GET['action'] ?? 'liste';

/* ================================================================
   POST
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $fa = $_POST['form_action'] ?? '';

    /* ---- Supprimer ---- */
    if ($fa === 'supprimer') {
        try {
            $row = db()->prepare("SELECT photo FROM gouvernance WHERE id=? LIMIT 1");
            $row->execute([(int)$_POST['id']]);
            $r = $row->fetch();
            if (!empty($r['photo']) && file_exists($uploadDir . $r['photo'])) @unlink($uploadDir . $r['photo']);
            db()->prepare("DELETE FROM gouvernance WHERE id=?")->execute([(int)$_POST['id']]);
            journaliser('gouv_supprime', $adminCourant['id']);
        } catch (Throwable $e) {}
        header('Location: ' . BASE_URL . '/admin/gouvernance.php');
        exit;
    }

    /* ---- Toggle actif ---- */
    if ($fa === 'toggle') {
        try {
            db()->prepare("UPDATE gouvernance SET actif = 1 - actif WHERE id=?")->execute([(int)$_POST['id']]);
        } catch (Throwable $e) {}
        header('Location: ' . BASE_URL . '/admin/gouvernance.php');
        exit;
    }

    /* ---- Enregistrer ---- */
    if ($fa === 'enregistrer') {
        $id    = (int)($_POST['id']    ?? 0);
        $nom   = trim($_POST['nom']    ?? '');
        $titre = trim($_POST['titre']  ?? '');
        $bio   = trim($_POST['biographie'] ?? '');
        $ordre = (int)($_POST['ordre'] ?? 0);
        $actif = isset($_POST['actif']) ? 1 : 0;

        if ($nom === '' || $titre === '') {
            $erreur = "Le nom et le titre sont obligatoires.";
            $action = 'form';
        } else {
            /* Upload photo */
            $nouvellePhoto = null;
            if (!empty($_FILES['photo']['name'])) {
                $nouvellePhoto = uploadPhotoGouv($_FILES['photo'], $uploadDir);
                if ($nouvellePhoto === null && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $erreur = "Format non autorisé ou fichier trop lourd (max 6 Mo — JPG, PNG, WebP).";
                    $action = 'form';
                }
            }

            if (!$erreur) {
                try {
                    if ($id) {
                        $ancRow = db()->prepare("SELECT photo FROM gouvernance WHERE id=? LIMIT 1");
                        $ancRow->execute([$id]);
                        $anc = $ancRow->fetch();

                        $sets = "nom=?,titre=?,biographie=?,ordre=?,actif=?";
                        $vals = [$nom, $titre, $bio, $ordre, $actif];

                        if ($nouvellePhoto) {
                            $sets .= ",photo=?";
                            $vals[] = $nouvellePhoto;
                            if (!empty($anc['photo']) && file_exists($uploadDir . $anc['photo'])) {
                                @unlink($uploadDir . $anc['photo']);
                            }
                        }
                        if (isset($_POST['supprimer_photo']) && !$nouvellePhoto) {
                            $sets .= ",photo=NULL";
                            if (!empty($anc['photo']) && file_exists($uploadDir . $anc['photo'])) {
                                @unlink($uploadDir . $anc['photo']);
                            }
                        }

                        $vals[] = $id;
                        db()->prepare("UPDATE gouvernance SET $sets WHERE id=?")->execute($vals);
                        journaliser('gouv_modifie', $adminCourant['id']);
                    } else {
                        db()->prepare(
                            "INSERT INTO gouvernance (nom,titre,biographie,photo,ordre,actif) VALUES (?,?,?,?,?,?)"
                        )->execute([$nom, $titre, $bio, $nouvellePhoto, $ordre, $actif]);
                        journaliser('gouv_cree', $adminCourant['id']);
                    }
                    header('Location: ' . BASE_URL . '/admin/gouvernance.php?success=1');
                    exit;
                } catch (Throwable $e) {
                    $erreur = "Enregistrement impossible. Réessayez.";
                    $action = 'form';
                }
            }
        }
    }
}

/* ================================================================
   Charger pour édition
   ================================================================ */
$item = ['id'=>0,'nom'=>'','titre'=>'','biographie'=>'','photo'=>null,'ordre'=>0,'actif'=>1];
if ($action === 'modifier' && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM gouvernance WHERE id=? LIMIT 1");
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
    <div class="alert alert-success">Membre enregistré avec succès.</div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error"><?= e($erreur) ?></div>
<?php endif; ?>

<?php if ($action === 'form'): ?>
<!-- =================== FORMULAIRE =================== -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $item['id'] ? 'Modifier un membre' : 'Nouveau membre' ?></h3>
        <a href="<?= BASE_URL ?>/admin/gouvernance.php" class="btn btn-ghost btn-sm">← Retour</a>
    </div>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <!-- Photo portrait -->
        <div class="form-group">
            <label>Photo portrait</label>
            <?php if (!empty($item['photo'])): ?>
            <div style="display:flex;gap:16px;align-items:flex-start;margin-bottom:12px;flex-wrap:wrap;">
                <img src="<?= $uploadBase . e($item['photo']) ?>"
                     alt="Photo actuelle"
                     style="width:100px;aspect-ratio:3/4;object-fit:cover;object-position:top;
                            border-radius:var(--radius-md);border:1px solid var(--border);">
                <div>
                    <p style="font-size:.82rem;color:var(--gray-500);margin:0 0 8px;">
                        Fichier : <?= e($item['photo']) ?>
                    </p>
                    <label style="display:flex;align-items:center;gap:8px;font-size:.85rem;cursor:pointer;">
                        <input type="checkbox" name="supprimer_photo" value="1">
                        Supprimer cette photo
                    </label>
                </div>
            </div>
            <?php endif; ?>
            <input type="file" name="photo" id="photoInput" class="form-control"
                   accept="image/jpeg,image/png,image/webp">
            <small style="color:var(--gray-400)">
                JPG, PNG ou WebP · max 6 Mo · format portrait recommandé (ex : 400×530 px)
            </small>
            <div id="photoPreviewWrap" style="display:none;margin-top:10px;">
                <img id="photoPreview" src="" alt="Aperçu"
                     style="width:100px;aspect-ratio:3/4;object-fit:cover;object-position:top;
                            border-radius:var(--radius-md);border:1px solid var(--border);">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="nom">Nom complet <span style="color:red">*</span></label>
                <input type="text" id="nom" name="nom" class="form-control" required
                       placeholder="Ex : Mony Beya Bienvenu"
                       value="<?= e($item['nom']) ?>">
            </div>
            <div class="form-group">
                <label for="titre">Titre / Fonction <span style="color:red">*</span></label>
                <input type="text" id="titre" name="titre" class="form-control" required
                       placeholder="Ex : Directeur Général"
                       value="<?= e($item['titre']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="biographie">Biographie courte <span style="font-weight:400;color:var(--gray-400)">(optionnel)</span></label>
            <textarea id="biographie" name="biographie" class="form-control"
                      style="min-height:100px;"
                      placeholder="Parcours, expériences clés…"><?= e($item['biographie']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="ordre">Ordre d'affichage</label>
                <input type="number" id="ordre" name="ordre" class="form-control"
                       min="0" max="99" style="max-width:120px;"
                       value="<?= (int)$item['ordre'] ?>">
                <small style="color:var(--gray-400)">1 = affiché en premier</small>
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
            <a href="<?= BASE_URL ?>/admin/gouvernance.php" class="btn btn-ghost">Annuler</a>
            <?php if ($item['id']): ?>
                <a href="<?= BASE_URL ?>/pages/gouvernance.php" target="_blank"
                   class="btn btn-ghost btn-sm">👁 Voir la page</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<script>
document.getElementById('photoInput').addEventListener('change', function () {
    var wrap = document.getElementById('photoPreviewWrap');
    var prev = document.getElementById('photoPreview');
    if (this.files && this.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            prev.src = e.target.result;
            wrap.style.display = 'block';
        };
        reader.readAsDataURL(this.files[0]);
    } else {
        wrap.style.display = 'none';
    }
});
</script>

<?php else: ?>
<!-- =================== LISTE =================== -->
<?php
$liste = [];
try { $liste = db()->query("SELECT * FROM gouvernance ORDER BY ordre ASC, id ASC")->fetchAll(); }
catch (Throwable $e) { $liste = []; }
?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Membres de la gouvernance</h3>
        <div class="flex gap-8">
            <a href="<?= BASE_URL ?>/pages/gouvernance.php" target="_blank"
               class="btn btn-ghost btn-sm">👁 Voir la page</a>
            <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouveau membre</a>
        </div>
    </div>
    <p style="font-size:.85rem;color:var(--gray-500);margin-bottom:16px;">
        Ces membres s'affichent sur la page <strong>«&nbsp;Gouvernance&nbsp;»</strong> avec leur photo, nom et titre.
        Modifiez l'ordre d'affichage pour changer leur position.
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th>Ordre</th>
                <th>Photo</th>
                <th>Nom</th>
                <th>Titre</th>
                <th>Statut</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($liste)): ?>
            <tr><td colspan="6">Aucun membre. <a href="?action=nouveau">En ajouter un</a>.</td></tr>
        <?php else: foreach ($liste as $m): ?>
            <tr style="<?= !$m['actif'] ? 'opacity:.45;' : '' ?>">
                <td style="font-family:var(--font-data);color:var(--gray-400);width:56px;">
                    <?= (int)$m['ordre'] ?>
                </td>
                <td style="width:64px;">
                    <?php if (!empty($m['photo'])): ?>
                        <img src="<?= $uploadBase . e($m['photo']) ?>" alt=""
                             style="width:48px;aspect-ratio:3/4;object-fit:cover;
                                    object-position:top;border-radius:6px;display:block;">
                    <?php else: ?>
                        <div style="width:48px;aspect-ratio:3/4;background:var(--gray-100);
                                    border-radius:6px;display:flex;align-items:center;
                                    justify-content:center;font-size:.8rem;color:var(--gray-400);">
                            👤
                        </div>
                    <?php endif; ?>
                </td>
                <td><strong><?= e($m['nom']) ?></strong></td>
                <td style="color:var(--gray-600);font-size:.88rem;"><?= e($m['titre']) ?></td>
                <td>
                    <?= $m['actif']
                        ? '<span class="badge badge-service">Visible</span>'
                        : '<span class="badge badge-confirm">Masqué</span>' ?>
                </td>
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
                              onsubmit="return confirm('Supprimer ce membre ?');">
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
