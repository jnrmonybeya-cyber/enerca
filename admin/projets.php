<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu  = 'projets';
$uploadDir   = __DIR__ . '/../assets/uploads/projets/';
$uploadBase  = BASE_URL . '/assets/uploads/projets/';

$categories = ['en_service' => 'En service', 'en_developpement' => 'En développement', 'futur' => 'Futur'];
$erreur = null;
$action = $_GET['action'] ?? 'liste';

function slugifyProjet(string $texte): string {
    $texte = iconv('UTF-8', 'ASCII//TRANSLIT', $texte) ?: $texte;
    return trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $texte)), '-') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
}

/**
 * Sauvegarde un fichier image uploadé pour un projet.
 * Retourne le nom du fichier ou null en cas d'erreur.
 */
function sauvegarderImageProjet(array $file, string $dir): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 5 * 1024 * 1024)  return null;
    $exts  = ['jpg', 'jpeg', 'png', 'webp'];
    $mimes = ['image/jpeg', 'image/png', 'image/webp'];
    $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true)) return null;
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if (!in_array($finfo->file($file['tmp_name']), $mimes, true)) return null;
    $nom = 'projet-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $nom)) return null;
    return $nom;
}

/* ================================================================
   POST — Enregistrer (créer ou modifier)
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();
    $id                = (int)($_POST['id'] ?? 0);
    $nom               = trim($_POST['nom'] ?? '');
    $categorie         = $_POST['categorie'] ?? '';
    $description       = trim($_POST['description'] ?? '');
    $puissanceObjectif = trim($_POST['puissance_objectif'] ?? '');
    $statutLibelle     = trim($_POST['statut_libelle'] ?? '');

    if ($nom === '' || !isset($categories[$categorie])) {
        $erreur = "Merci de renseigner un nom et une catégorie valide.";
        $action = $id ? 'modifier' : 'nouveau';
    } else {
        /* ── Image principale ──────────────────────────────────── */
        $imageNouvelle = null;
        if (!empty($_FILES['photo_principale']['name'])) {
            $imageNouvelle = sauvegarderImageProjet($_FILES['photo_principale'], $uploadDir);
            if (!$imageNouvelle) {
                $erreur = "Image : format invalide (JPG/PNG/WebP) ou taille supérieure à 5 Mo.";
                $action = $id ? 'modifier' : 'nouveau';
            }
        }

        if (!$erreur) {
            try {
                /* Supprimer l'ancienne image si on en envoie une nouvelle */
                if ($imageNouvelle && $id) {
                    try {
                        $stmtAnc = db()->prepare("SELECT photo_principale FROM projets WHERE id=?");
                        $stmtAnc->execute([$id]);
                        $ancienFich = $stmtAnc->fetchColumn();
                        if ($ancienFich && file_exists($uploadDir . $ancienFich)) {
                            @unlink($uploadDir . $ancienFich);
                        }
                    } catch (Throwable $e) {}
                }

                if ($id) {
                    if ($imageNouvelle) {
                        $stmt = db()->prepare("UPDATE projets SET nom=?, categorie=?, description=?, puissance_objectif=?, statut_libelle=?, photo_principale=? WHERE id=?");
                        $stmt->execute([$nom, $categorie, $description ?: null, $puissanceObjectif ?: null, $statutLibelle ?: null, $imageNouvelle, $id]);
                    } else {
                        $stmt = db()->prepare("UPDATE projets SET nom=?, categorie=?, description=?, puissance_objectif=?, statut_libelle=? WHERE id=?");
                        $stmt->execute([$nom, $categorie, $description ?: null, $puissanceObjectif ?: null, $statutLibelle ?: null, $id]);
                    }
                } else {
                    $slug = slugifyProjet($nom);
                    $stmt = db()->prepare("INSERT INTO projets (nom, slug, categorie, description, puissance_objectif, statut_libelle, photo_principale) VALUES (?,?,?,?,?,?,?)");
                    $stmt->execute([$nom, $slug, $categorie, $description ?: null, $puissanceObjectif ?: null, $statutLibelle ?: null, $imageNouvelle]);
                }
                journaliser('projet_enregistre', $adminCourant['id'], $nom);
                header('Location: ' . BASE_URL . '/admin/projets.php?success=1'); exit;
            } catch (Throwable $e) {
                $erreur = "Enregistrement impossible.";
                $action = $id ? 'modifier' : 'nouveau';
            }
        }
    }
}

/* ================================================================
   POST — Supprimer
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    try {
        /* Supprimer l'image physique si elle existe */
        $stmtImg = db()->prepare("SELECT photo_principale FROM projets WHERE id=?");
        $stmtImg->execute([(int)$_POST['id']]);
        $imgFich = $stmtImg->fetchColumn();
        if ($imgFich && file_exists($uploadDir . $imgFich)) {
            @unlink($uploadDir . $imgFich);
        }
        db()->prepare("DELETE FROM projets WHERE id = ?")->execute([(int)$_POST['id']]);
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/projets.php'); exit;
}

/* ================================================================
   Chargement formulaire
   ================================================================ */
$item = ['id'=>0,'nom'=>'','categorie'=>'','description'=>'','puissance_objectif'=>'','statut_libelle'=>'','photo_principale'=>''];
if ($action === 'modifier' && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM projets WHERE id=?");
        $stmt->execute([(int)$_GET['id']]);
        $found = $stmt->fetch();
        if ($found) $item = $found;
    } catch (Throwable $e) {}
}

$pageTitle = $action === 'liste' ? 'Projets' : ($item['id'] ? 'Modifier un projet' : 'Nouveau projet');
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?><div class="alert alert-success">✅ Projet enregistré.</div><?php endif; ?>
<?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>

<?php if ($action === 'nouveau' || $action === 'modifier'): ?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $item['id'] ? 'Modifier le projet' : 'Nouveau projet' ?></h3>
        <a href="<?= BASE_URL ?>/admin/projets.php" class="btn btn-ghost btn-sm">← Retour</a>
    </div>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <div class="form-row">
            <div class="form-group">
                <label>Nom du projet <span style="color:red">*</span></label>
                <input type="text" name="nom" class="form-control" required value="<?= e($item['nom']) ?>">
            </div>
            <div class="form-group">
                <label>Catégorie <span style="color:red">*</span></label>
                <select name="categorie" class="form-control" required>
                    <option value="">Sélectionner…</option>
                    <?php foreach ($categories as $k=>$l): ?>
                        <option value="<?= $k ?>" <?= $item['categorie']===$k?'selected':'' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Puissance objectif</label>
                <input type="text" name="puissance_objectif" class="form-control"
                       placeholder="ex: 60 MW" value="<?= e($item['puissance_objectif'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Statut (libellé libre)</label>
                <input type="text" name="statut_libelle" class="form-control"
                       placeholder="ex: sous réserve de validation" value="<?= e($item['statut_libelle'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="4"><?= e($item['description'] ?? '') ?></textarea>
        </div>

        <?php /* ── Image principale ── */ ?>
        <div class="form-group" style="margin-top:8px;">
            <label>Image du projet <span style="color:var(--gray-400);font-weight:400;">(JPG / PNG / WebP, max 5 Mo)</span></label>
            <div style="display:flex;align-items:flex-start;gap:20px;flex-wrap:wrap;">
                <div style="flex:1;min-width:220px;">
                    <input type="file" name="photo_principale" class="form-control"
                           accept="image/jpeg,image/png,image/webp"
                           onchange="previewProjetImage(this)">
                    <span style="font-size:.8rem;color:var(--gray-400);">
                        Affichée sur la carte du projet et dans la fiche détail.
                    </span>
                </div>
                <div id="projetImgWrap" style="<?= empty($item['photo_principale']) ? 'display:none;' : '' ?>flex-shrink:0;">
                    <?php if (!empty($item['photo_principale'])): ?>
                        <img id="projetImgPreview"
                             src="<?= $uploadBase . e($item['photo_principale']) ?>"
                             alt="Image actuelle"
                             style="max-height:130px;max-width:220px;border-radius:8px;
                                    border:1px solid var(--border);object-fit:cover;">
                        <p style="font-size:.75rem;color:var(--gray-400);margin:4px 0 0;text-align:center;">Image actuelle</p>
                    <?php else: ?>
                        <img id="projetImgPreview" src="#" alt=""
                             style="max-height:130px;max-width:220px;border-radius:8px;
                                    border:1px solid var(--border);object-fit:cover;">
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="flex gap-8" style="margin-top:8px;">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/projets.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>

<script>
function previewProjetImage(input) {
    const img  = document.getElementById('projetImgPreview');
    const wrap = document.getElementById('projetImgWrap');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { img.src = e.target.result; wrap.style.display = ''; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php else:
    $liste = [];
    try { $liste = db()->query("SELECT * FROM projets ORDER BY created_at DESC")->fetchAll(); } catch (Throwable $e) {}
?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Tous les projets</h3>
        <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouveau projet</a>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:64px;">Image</th>
                <th>Nom</th>
                <th>Catégorie</th>
                <th>Puissance objectif</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($liste)): ?>
            <tr><td colspan="5">Aucun projet enregistré.</td></tr>
        <?php else: foreach ($liste as $p): ?>
            <tr>
                <td>
                    <?php if (!empty($p['photo_principale'])): ?>
                        <img src="<?= $uploadBase . e($p['photo_principale']) ?>"
                             alt="" style="width:56px;height:42px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
                    <?php else: ?>
                        <div style="width:56px;height:42px;background:var(--bg-alt);border-radius:4px;
                                    display:flex;align-items:center;justify-content:center;
                                    color:var(--gray-400);font-size:1.1rem;">📁</div>
                    <?php endif; ?>
                </td>
                <td><strong><?= e($p['nom']) ?></strong></td>
                <td><span class="tag"><?= e($categories[$p['categorie']] ?? $p['categorie']) ?></span></td>
                <td><?= e($p['puissance_objectif'] ?? '—') ?></td>
                <td>
                    <div class="action-icons">
                        <a href="?action=modifier&id=<?= (int)$p['id'] ?>">Modifier</a>
                        <form method="post" onsubmit="return confirm('Supprimer ce projet ?');" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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
