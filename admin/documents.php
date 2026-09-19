<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'documents';

$categoriesLabels = [
    'rapport_annuel' => 'Rapports annuels', 'tarifs' => 'Tarifs', 'conditions_abonnement' => "Conditions d'abonnement",
    'procedure_branchement' => 'Procédures de branchement', 'appel_offres' => "Appels d'offres",
    'communique' => 'Communiqués', 'rapport_projet' => 'Rapports de projets', 'reglementaire' => 'Documents réglementaires',
];
$erreur = null;
$action = $_GET['action'] ?? 'liste';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();
    $titre = trim($_POST['titre'] ?? '');
    $categorie = $_POST['categorie'] ?? '';
    $description = trim($_POST['description'] ?? '');

    if ($titre === '' || !isset($categoriesLabels[$categorie])) {
        $erreur = "Merci de renseigner un titre et une catégorie valide.";
        $action = 'nouveau';
    } elseif (empty($_FILES['fichier']['name'])) {
        $erreur = "Merci de sélectionner un fichier PDF à téléverser.";
        $action = 'nouveau';
    } else {
        $tailleMax = 15 * 1024 * 1024; // 15 Mo
        if ($_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
            $erreur = "Le téléversement a échoué.";
            $action = 'nouveau';
        } elseif ($_FILES['fichier']['size'] > $tailleMax) {
            $erreur = "Le fichier dépasse la taille maximale autorisée (15 Mo).";
            $action = 'nouveau';
        } else {
            $extension = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
            $mimeReel  = function_exists('mime_content_type') ? mime_content_type($_FILES['fichier']['tmp_name']) : null;

            if ($extension !== 'pdf' || ($mimeReel && $mimeReel !== 'application/pdf')) {
                $erreur = "Seuls les fichiers PDF sont acceptés.";
                $action = 'nouveau';
            } else {
                $dossier = __DIR__ . '/../assets/uploads/documents/';
                if (!is_dir($dossier)) mkdir($dossier, 0755, true);
                $nomFichier = bin2hex(random_bytes(12)) . '.pdf';

                if (move_uploaded_file($_FILES['fichier']['tmp_name'], $dossier . $nomFichier)) {
                    try {
                        $stmt = db()->prepare("INSERT INTO documents (titre, categorie, fichier, taille_ko, description, date_publication) VALUES (?,?,?,?,?, CURDATE())");
                        $stmt->execute([$titre, $categorie, 'assets/uploads/documents/' . $nomFichier, (int)round($_FILES['fichier']['size'] / 1024), $description ?: null]);
                        journaliser('document_ajoute', $adminCourant['id']);
                        header('Location: ' . BASE_URL . '/admin/documents.php?success=1'); exit;
                    } catch (Throwable $e) {
                        $erreur = "Le document n'a pas pu être enregistré en base.";
                        $action = 'nouveau';
                    }
                } else {
                    $erreur = "Le fichier n'a pas pu être enregistré sur le serveur.";
                    $action = 'nouveau';
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    try {
        $stmt = db()->prepare("SELECT fichier FROM documents WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $doc = $stmt->fetch();
        db()->prepare("DELETE FROM documents WHERE id = ?")->execute([(int)$_POST['id']]);
        if ($doc && !empty($doc['fichier'])) {
            $chemin = __DIR__ . '/../' . $doc['fichier'];
            if (is_file($chemin)) @unlink($chemin);
        }
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/documents.php'); exit;
}

$pageTitle = $action === 'liste' ? 'Documents' : 'Ajouter un document';
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?><div class="alert alert-success">Document ajouté à la bibliothèque.</div><?php endif; ?>
<?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>

<?php if ($action === 'nouveau'): ?>
<div class="admin-panel">
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <div class="form-row">
            <div class="form-group"><label>Titre du document</label><input type="text" name="titre" class="form-control" required value="<?= e($_POST['titre'] ?? '') ?>"></div>
            <div class="form-group"><label>Catégorie</label>
                <select name="categorie" class="form-control" required>
                    <option value="">Sélectionner…</option>
                    <?php foreach ($categoriesLabels as $k=>$l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control"></textarea></div>
        <div class="form-group">
            <label>Fichier PDF</label>
            <input type="file" name="fichier" class="form-control" accept="application/pdf" required>
            <p class="form-hint">15 Mo maximum, format PDF uniquement.</p>
        </div>
        <div class="flex gap-8">
            <button type="submit" class="btn btn-primary">Téléverser</button>
            <a href="<?= BASE_URL ?>/admin/documents.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>
<?php else:
    $liste = [];
    try { $liste = db()->query("SELECT * FROM documents ORDER BY date_publication DESC")->fetchAll(); } catch (Throwable $e) {}
?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Bibliothèque de documents</h3>
        <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Ajouter un document</a>
    </div>
    <table class="data-table">
        <thead><tr><th>Titre</th><th>Catégorie</th><th>Taille</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($liste)): ?><tr><td colspan="5">Aucun document dans la bibliothèque.</td></tr>
        <?php else: foreach ($liste as $d): ?>
            <tr>
                <td><strong><?= e($d['titre']) ?></strong></td>
                <td><span class="tag"><?= e($categoriesLabels[$d['categorie']] ?? $d['categorie']) ?></span></td>
                <td><?= $d['taille_ko'] ? number_format($d['taille_ko']/1024, 1) . ' Mo' : '—' ?></td>
                <td><?= $d['date_publication'] ? date('d/m/Y', strtotime($d['date_publication'])) : '—' ?></td>
                <td>
                    <div class="action-icons">
                        <a href="<?= BASE_URL ?>/<?= e($d['fichier']) ?>" target="_blank">Voir</a>
                        <form method="post" onsubmit="return confirm('Supprimer ce document ?');" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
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
