<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'partenaires';

$erreur = null;
$action = $_GET['action'] ?? 'liste';

/* ------------------------------------------------------------------ */
/* ENREGISTREMENT (création + modification)                             */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();
    $id              = (int)($_POST['id'] ?? 0);
    $nom             = trim($_POST['nom'] ?? '');
    $pays            = trim($_POST['pays'] ?? '');
    $drapeau         = trim($_POST['drapeau'] ?? '');
    $domaine         = trim($_POST['domaine_cooperation'] ?? '');
    $impact          = trim($_POST['description_impact'] ?? '');
    $siteWeb         = trim($_POST['site_web'] ?? '');
    $logoActuel      = trim($_POST['logo_actuel'] ?? '');

    if ($nom === '') {
        $erreur = "Merci de renseigner le nom du partenaire.";
        $action = $id ? 'modifier' : 'nouveau';
    } else {
        /* ---- Gestion du logo ---- */
        $logoFinal = $logoActuel; // conserve l'ancien si pas de nouveau fichier

        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $tailleMax = 5 * 1024 * 1024; // 5 Mo
            $extOk     = ['jpg','jpeg','png','gif','webp','svg'];
            $mimesOk   = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
            $ext       = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $mime      = function_exists('mime_content_type') ? mime_content_type($_FILES['logo']['tmp_name']) : 'image/png';

            if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
                $erreur = "Erreur de téléversement du logo (code " . $_FILES['logo']['error'] . ").";
            } elseif ($_FILES['logo']['size'] > $tailleMax) {
                $erreur = "Logo trop lourd (max 5 Mo).";
            } elseif (!in_array($ext, $extOk) || !in_array($mime, $mimesOk)) {
                $erreur = "Format de logo non accepté (JPG, PNG, GIF, WebP, SVG).";
            } else {
                $dossier = __DIR__ . '/../assets/uploads/partenaires/';
                if (!is_dir($dossier)) mkdir($dossier, 0755, true);
                $nomFichier = 'logo-' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $dossier . $nomFichier)) {
                    // Supprimer l'ancien logo s'il existe
                    if ($logoActuel && is_file(__DIR__ . '/../' . $logoActuel)) {
                        @unlink(__DIR__ . '/../' . $logoActuel);
                    }
                    $logoFinal = 'assets/uploads/partenaires/' . $nomFichier;
                } else {
                    $erreur = "Le fichier logo n'a pas pu être sauvegardé.";
                }
            }

            if ($erreur) {
                $action = $id ? 'modifier' : 'nouveau';
            }
        }

        if (!$erreur) {
            try {
                if ($id) {
                    $stmt = db()->prepare("UPDATE partenaires SET nom=?, pays=?, drapeau=?, logo=?, domaine_cooperation=?, description_impact=?, site_web=? WHERE id=?");
                    $stmt->execute([$nom, $pays ?: null, $drapeau ?: null, $logoFinal ?: null, $domaine ?: null, $impact ?: null, $siteWeb ?: null, $id]);
                } else {
                    $stmt = db()->prepare("INSERT INTO partenaires (nom, pays, drapeau, logo, domaine_cooperation, description_impact, site_web) VALUES (?,?,?,?,?,?,?)");
                    $stmt->execute([$nom, $pays ?: null, $drapeau ?: null, $logoFinal ?: null, $domaine ?: null, $impact ?: null, $siteWeb ?: null]);
                }
                journaliser('partenaire_enregistre', $adminCourant['id']);
                header('Location: ' . BASE_URL . '/admin/partenaires.php?success=1'); exit;
            } catch (Throwable $e) {
                $erreur = "Enregistrement impossible : " . $e->getMessage();
                $action = $id ? 'modifier' : 'nouveau';
            }
        }
    }
}

/* ------------------------------------------------------------------ */
/* SUPPRESSION                                                           */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    try {
        $stmt = db()->prepare("SELECT logo FROM partenaires WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $old = $stmt->fetch();
        db()->prepare("DELETE FROM partenaires WHERE id = ?")->execute([(int)$_POST['id']]);
        if ($old && !empty($old['logo']) && is_file(__DIR__ . '/../' . $old['logo'])) {
            @unlink(__DIR__ . '/../' . $old['logo']);
        }
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/partenaires.php'); exit;
}

/* ------------------------------------------------------------------ */
/* Chargement pour le formulaire de modification                        */
/* ------------------------------------------------------------------ */
$item = ['id'=>0,'nom'=>'','pays'=>'','drapeau'=>'','logo'=>'','domaine_cooperation'=>'','description_impact'=>'','site_web'=>''];
if (in_array($action, ['modifier']) && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM partenaires WHERE id=?");
        $stmt->execute([(int)$_GET['id']]);
        $found = $stmt->fetch();
        if ($found) $item = $found;
    } catch (Throwable $e) {}
}

$pageTitle = match($action) {
    'nouveau'  => 'Nouveau partenaire',
    'modifier' => 'Modifier un partenaire',
    default    => 'Partenaires',
};
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">✅ Partenaire enregistré avec succès.</div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error">❌ <?= e($erreur) ?></div>
<?php endif; ?>

<!-- ============================================================ -->
<!-- FORMULAIRE                                                     -->
<!-- ============================================================ -->
<?php if ($action === 'nouveau' || $action === 'modifier'): ?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= e($pageTitle) ?></h3>
        <a href="<?= BASE_URL ?>/admin/partenaires.php" class="btn btn-ghost btn-sm">← Retour</a>
    </div>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
        <input type="hidden" name="logo_actuel" value="<?= e($item['logo'] ?? '') ?>">

        <!-- Nom + Pays -->
        <div class="form-row">
            <div class="form-group">
                <label>Nom du partenaire <span style="color:var(--danger)">*</span></label>
                <input type="text" name="nom" class="form-control" required
                       value="<?= e($_POST['nom'] ?? $item['nom']) ?>"
                       placeholder="ex : Banque mondiale">
            </div>
            <div class="form-group">
                <label>Pays / Région</label>
                <input type="text" name="pays" class="form-control"
                       value="<?= e($_POST['pays'] ?? $item['pays']) ?>"
                       placeholder="ex : International">
            </div>
        </div>

        <!-- Drapeau + Site web -->
        <div class="form-row">
            <div class="form-group">
                <label>Emoji drapeau</label>
                <input type="text" name="drapeau" class="form-control"
                       value="<?= e($_POST['drapeau'] ?? $item['drapeau'] ?? '') ?>"
                       placeholder="ex : 🌍 🇨🇳 🇫🇷 🇸🇦 🇦🇪"
                       style="font-size:1.4rem;letter-spacing:4px;">
                <p class="form-hint">Copier-coller un emoji drapeau depuis votre clavier.</p>
            </div>
            <div class="form-group">
                <label>Site web (facultatif)</label>
                <input type="url" name="site_web" class="form-control"
                       value="<?= e($_POST['site_web'] ?? $item['site_web'] ?? '') ?>"
                       placeholder="https://www.exemple.org">
            </div>
        </div>

        <!-- Logo -->
        <div class="form-group">
            <label>Logo du partenaire</label>
            <?php if (!empty($item['logo'])): ?>
                <div style="margin-bottom:10px;display:flex;align-items:center;gap:16px;">
                    <img src="<?= BASE_URL . '/' . e($item['logo']) ?>" alt="Logo actuel"
                         style="height:60px;max-width:180px;object-fit:contain;border:1px solid var(--border);border-radius:8px;padding:6px;background:#fff;">
                    <span style="font-size:0.82rem;color:var(--text-muted);">Logo actuel — remplacé si vous en téléversez un nouveau</span>
                </div>
            <?php endif; ?>
            <input type="file" name="logo" class="form-control"
                   accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml">
            <p class="form-hint">JPG, PNG, WebP ou SVG — 5 Mo max. Fond blanc ou transparent recommandé.</p>
        </div>

        <!-- Domaine de coopération -->
        <div class="form-group">
            <label>Domaine de coopération</label>
            <input type="text" name="domaine_cooperation" class="form-control"
                   value="<?= e($_POST['domaine_cooperation'] ?? $item['domaine_cooperation'] ?? '') ?>"
                   placeholder="ex : Financement d'infrastructures électriques">
            <p class="form-hint">Résumé court affiché comme sous-titre sur la carte.</p>
        </div>

        <!-- Description de l'impact -->
        <div class="form-group">
            <label>Description de l'impact</label>
            <textarea name="description_impact" class="form-control" rows="5"
                      placeholder="Décrivez les projets financés, les résultats obtenus, les montants investis, le nombre de bénéficiaires…"><?= e($_POST['description_impact'] ?? $item['description_impact'] ?? '') ?></textarea>
            <p class="form-hint">Texte affiché en détail sur la page publique. Décrivez l'impact concret du partenariat.</p>
        </div>

        <div class="flex gap-8">
            <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/partenaires.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>

<!-- ============================================================ -->
<!-- LISTE                                                          -->
<!-- ============================================================ -->
<?php else:
    $liste = [];
    try { $liste = db()->query("SELECT * FROM partenaires ORDER BY nom ASC")->fetchAll(); } catch (Throwable $e) {}
?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Tous les partenaires
            <span style="font-size:0.8rem;font-weight:400;color:var(--text-muted);margin-left:8px;"><?= count($liste) ?> partenaire<?= count($liste) > 1 ? 's' : '' ?></span>
        </h3>
        <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouveau partenaire</a>
    </div>

    <?php if (empty($liste)): ?>
        <p style="color:var(--gray-400);">Aucun partenaire enregistré.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:60px;">Logo</th>
                    <th>Nom</th>
                    <th>Pays</th>
                    <th>Domaine</th>
                    <th>Impact</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($liste as $p): ?>
                <tr>
                    <td>
                        <?php if (!empty($p['logo'])): ?>
                            <img src="<?= BASE_URL . '/' . e($p['logo']) ?>" alt=""
                                 style="height:36px;max-width:80px;object-fit:contain;border-radius:4px;background:#f8fafc;padding:2px;border:1px solid var(--border);">
                        <?php else: ?>
                            <span style="font-size:1.5rem;"><?= $p['drapeau'] ?? '🌍' ?></span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($p['nom']) ?></strong></td>
                    <td><?= e($p['pays'] ?? '—') ?></td>
                    <td style="max-width:200px;white-space:normal;"><?= e(enerca_tronquer($p['domaine_cooperation'] ?? '', 50)) ?></td>
                    <td>
                        <?php if (!empty($p['description_impact'])): ?>
                            <span class="tag" style="background:var(--gray-100);color:var(--success);">✅ Renseigné</span>
                        <?php else: ?>
                            <span class="tag" style="background:#fff8e1;color:#b45309;">⚠ À compléter</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-icons">
                            <a href="?action=modifier&id=<?= (int)$p['id'] ?>">Modifier</a>
                            <form method="post" onsubmit="return confirm('Supprimer ce partenaire ?');" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="supprimer">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="danger">Supprimer</button>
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
