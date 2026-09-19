<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu  = 'actualites';
$categories  = ['Projets', 'Production', 'Clients', 'Partenariats', 'Evenements', 'Institutionnel'];
$uploadDir   = __DIR__ . '/../assets/uploads/actualites/';
$uploadBase  = BASE_URL . '/assets/uploads/actualites/';

/**
 * Sauvegarde un fichier image uploadé, retourne le nom du fichier ou null.
 */
function sauvegarderImageActu(array $file, string $dir): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 5 * 1024 * 1024)  return null;
    $exts  = ['jpg', 'jpeg', 'png', 'webp'];
    $mimes = ['image/jpeg', 'image/png', 'image/webp'];
    $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true)) return null;
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if (!in_array($finfo->file($file['tmp_name']), $mimes, true)) return null;
    $nom = 'actu-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $nom)) return null;
    return $nom;
}

function slugify(string $texte): string {
    $texte = iconv('UTF-8', 'ASCII//TRANSLIT', $texte) ?: $texte;
    $texte = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $texte));
    return trim($texte, '-') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

$erreur = null;
$succes = null;
$action = $_GET['action'] ?? 'liste';

/* ================= ENREGISTRER (créer ou modifier) ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();
    $id        = (int)($_POST['id'] ?? 0);
    $titre     = trim($_POST['titre'] ?? '');
    $categorie = $_POST['categorie'] ?? '';
    $resume    = trim($_POST['resume'] ?? '');
    $contenu   = trim($_POST['contenu'] ?? '');
    $publie    = isset($_POST['publie']) ? 1 : 0;

    if ($titre === '' || !in_array($categorie, $categories, true)) {
        $erreur = "Merci de renseigner un titre et une catégorie valide.";
        $action = $id ? 'modifier' : 'nouveau';
    } else {
        try {
            /* ── Image principale ──────────────────────────────────────── */
            $imageNouvelle = null;
            if (!empty($_FILES['image_principale']['name'])) {
                $imageNouvelle = sauvegarderImageActu($_FILES['image_principale'], $uploadDir);
                if (!$imageNouvelle) {
                    $erreur = "Image : format invalide (JPG/PNG/WebP) ou taille supérieure à 5 Mo.";
                    $action = $id ? 'modifier' : 'nouveau';
                }
            }

            if (!$erreur) {
                /* ── Supprimer l'ancienne image si on en envoie une nouvelle ── */
                if ($imageNouvelle && $id) {
                    try {
                        $stmtAnc = db()->prepare("SELECT image_principale FROM actualites WHERE id=?");
                        $stmtAnc->execute([$id]);
                        $ancienFich = $stmtAnc->fetchColumn();
                        if ($ancienFich && file_exists($uploadDir . $ancienFich)) {
                            @unlink($uploadDir . $ancienFich);
                        }
                    } catch (Throwable $e) {}
                }

                if ($id) {
                    if ($imageNouvelle) {
                        $stmt = db()->prepare("UPDATE actualites SET titre=?, categorie=?, resume=?, contenu=?, publie=?, image_principale=?, date_publication = IF(? = 1 AND date_publication IS NULL, NOW(), date_publication) WHERE id=?");
                        $stmt->execute([$titre, $categorie, $resume, $contenu, $publie, $imageNouvelle, $publie, $id]);
                    } else {
                        $stmt = db()->prepare("UPDATE actualites SET titre=?, categorie=?, resume=?, contenu=?, publie=?, date_publication = IF(? = 1 AND date_publication IS NULL, NOW(), date_publication) WHERE id=?");
                        $stmt->execute([$titre, $categorie, $resume, $contenu, $publie, $publie, $id]);
                    }
                    journaliser('actualite_modifiee', $adminCourant['id'], $titre);
                } else {
                    $slug = slugify($titre);
                    $stmt = db()->prepare("INSERT INTO actualites (titre, slug, categorie, resume, contenu, image_principale, auteur_id, publie, date_publication) VALUES (?,?,?,?,?,?,?,?, IF(?=1, NOW(), NULL))");
                    $stmt->execute([$titre, $slug, $categorie, $resume, $contenu, $imageNouvelle, $adminCourant['id'], $publie, $publie]);
                    journaliser('actualite_creee', $adminCourant['id'], $titre);
                }
                header('Location: ' . BASE_URL . '/admin/actualites.php?success=1');
                exit;
            }
        } catch (Throwable $e) {
            $erreur = "Enregistrement impossible. Merci de réessayer.";
            $action = $id ? 'modifier' : 'nouveau';
        }
    }
}

/* ================= SUPPRIMER ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    try {
        /* Supprimer l'image physique si elle existe */
        $stmtImg = db()->prepare("SELECT image_principale FROM actualites WHERE id=?");
        $stmtImg->execute([(int)$_POST['id']]);
        $imgFich = $stmtImg->fetchColumn();
        if ($imgFich && file_exists($uploadDir . $imgFich)) {
            @unlink($uploadDir . $imgFich);
        }
        $stmt = db()->prepare("DELETE FROM actualites WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        journaliser('actualite_supprimee', $adminCourant['id']);
    } catch (Throwable $e) { /* ignoré */ }
    header('Location: ' . BASE_URL . '/admin/actualites.php');
    exit;
}

/* ================= CHARGER POUR ÉDITION ================= */
$articleEnCours = ['id' => 0, 'titre' => '', 'categorie' => '', 'resume' => '', 'contenu' => '', 'publie' => 0];
if ($action === 'modifier' && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM actualites WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_GET['id']]);
        $found = $stmt->fetch();
        if ($found) $articleEnCours = $found;
    } catch (Throwable $e) { /* ignoré */ }
}

$pageTitle = $action === 'liste' ? 'Actualités' : ($articleEnCours['id'] ? 'Modifier une actualité' : 'Nouvelle actualité');
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?><div class="alert alert-success">Actualité enregistrée avec succès.</div><?php endif; ?>
<?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>

<?php if ($action === 'nouveau' || $action === 'modifier'): ?>

    <div class="admin-panel">
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="enregistrer">
            <input type="hidden" name="id" value="<?= (int)$articleEnCours['id'] ?>">

            <div class="form-group">
                <label for="titre">Titre</label>
                <input type="text" id="titre" name="titre" class="form-control" required value="<?= e($articleEnCours['titre']) ?>">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="categorie" class="form-control" required>
                        <option value="">Sélectionner…</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= e($c) ?>" <?= $articleEnCours['categorie'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="display:flex;align-items:flex-end;">
                    <label style="display:flex;align-items:center;gap:8px;font-weight:500;">
                        <input type="checkbox" name="publie" value="1" <?= (int)$articleEnCours['publie'] === 1 ? 'checked' : '' ?>>
                        Publier immédiatement sur le site
                    </label>
                </div>
            </div>

            <?php /* ── Image principale ── */ ?>
            <div class="form-group" style="margin-top:4px;">
                <label>Image d'illustration <span style="color:var(--gray-400);font-weight:400;">(JPG / PNG / WebP, max 5 Mo)</span></label>
                <div style="display:flex;align-items:flex-start;gap:20px;flex-wrap:wrap;">
                    <div style="flex:1;min-width:220px;">
                        <input type="file" name="image_principale" class="form-control"
                               accept="image/jpeg,image/png,image/webp"
                               onchange="previewActuImage(this)">
                        <span style="font-size:.8rem;color:var(--gray-400);">
                            Sera affichée en vignette dans la liste et en entête de l'article.
                        </span>
                    </div>
                    <div id="actuImgWrap" style="<?= empty($articleEnCours['image_principale']) ? 'display:none;' : '' ?>flex-shrink:0;">
                        <?php if (!empty($articleEnCours['image_principale'])): ?>
                            <img id="actuImgPreview"
                                 src="<?= $uploadBase . e($articleEnCours['image_principale']) ?>"
                                 alt="Image actuelle"
                                 style="max-height:130px;max-width:220px;border-radius:8px;
                                        border:1px solid var(--border);object-fit:cover;">
                            <p style="font-size:.75rem;color:var(--gray-400);margin:4px 0 0;text-align:center;">Image actuelle</p>
                        <?php else: ?>
                            <img id="actuImgPreview" src="#" alt=""
                                 style="max-height:130px;max-width:220px;border-radius:8px;
                                        border:1px solid var(--border);object-fit:cover;">
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="resume">Résumé (aperçu liste / accueil)</label>
                <textarea id="resume" name="resume" class="form-control" style="min-height:80px;"><?= e($articleEnCours['resume']) ?></textarea>
            </div>
            <div class="form-group">
                <label for="contenu">Contenu complet</label>
                <textarea id="contenu" name="contenu" class="form-control" style="min-height:220px;"><?= e($articleEnCours['contenu']) ?></textarea>
            </div>

            <div class="flex gap-8">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="<?= BASE_URL ?>/admin/actualites.php" class="btn btn-ghost">Annuler</a>
            </div>
        </form>
    </div>

<script>
function previewActuImage(input) {
    const img  = document.getElementById('actuImgPreview');
    const wrap = document.getElementById('actuImgWrap');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            img.src = e.target.result;
            wrap.style.display = '';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php else: /* ================= LISTE ================= */
    $articles = [];
    try { $articles = db()->query("SELECT * FROM actualites ORDER BY created_at DESC")->fetchAll(); }
    catch (Throwable $e) { $articles = []; }
?>
    <div class="admin-panel">
        <div class="admin-panel-head">
            <h3 style="margin:0;">Toutes les actualités</h3>
            <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouvelle actualité</a>
        </div>

        <table class="data-table">
            <thead><tr><th style="width:64px;">Image</th><th>Titre</th><th>Catégorie</th><th>Statut</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($articles)): ?>
                <tr><td colspan="6">Aucune actualité pour le moment.</td></tr>
            <?php else: foreach ($articles as $a): ?>
                <tr>
                    <td>
                        <?php if (!empty($a['image_principale'])): ?>
                            <img src="<?= $uploadBase . e($a['image_principale']) ?>"
                                 alt="" style="width:56px;height:42px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
                        <?php else: ?>
                            <div style="width:56px;height:42px;background:var(--bg-alt);border-radius:4px;
                                        display:flex;align-items:center;justify-content:center;
                                        color:var(--gray-400);font-size:1.1rem;">📰</div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($a['titre']) ?></strong></td>
                    <td><span class="tag"><?= e($a['categorie']) ?></span></td>
                    <td><?= $a['publie'] ? '<span class="badge badge-service">Publiée</span>' : '<span class="badge badge-confirm">Brouillon</span>' ?></td>
                    <td><?= $a['date_publication'] ? date('d/m/Y', strtotime($a['date_publication'])) : '—' ?></td>
                    <td>
                        <div class="action-icons">
                            <a href="?action=modifier&id=<?= (int)$a['id'] ?>">Modifier</a>
                            <form method="post" onsubmit="return confirm('Supprimer définitivement cette actualité ?');" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="supprimer">
                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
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
