<?php
/**
 * ENERCA — Admin : Gestion de la timeline Histoire
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'histoire';
$pageTitle  = 'Histoire — Timeline';

$erreur = $succes = null;
$action = $_GET['action'] ?? 'liste';

/* ================================================================
   Créer la table si elle n'existe pas encore
   ================================================================ */
try {
    db()->exec("CREATE TABLE IF NOT EXISTS evenements_histoire (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        date_evenement   VARCHAR(30)  NOT NULL,
        annee_tri        INT          NOT NULL,
        titre            VARCHAR(200) NOT NULL,
        description      TEXT         NULL,
        localisation     VARCHAR(150) NULL,
        puissance        VARCHAR(50)  NULL,
        partenaire       VARCHAR(150) NULL,
        financement      VARCHAR(150) NULL,
        photo_principale VARCHAR(255) NULL,
        a_confirmer      TINYINT(1)   NOT NULL DEFAULT 0,
        ordre            INT          NOT NULL DEFAULT 0,
        created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {}

/* ================================================================
   POST
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $formAction = $_POST['form_action'] ?? '';

    /* ---- Supprimer ---- */
    if ($formAction === 'supprimer') {
        $id = (int)$_POST['id'];
        try {
            /* Supprimer la photo liée si elle existe */
            $row = db()->prepare("SELECT photo_principale FROM evenements_histoire WHERE id = ?");
            $row->execute([$id]);
            $old = $row->fetchColumn();
            if ($old) {
                $file = __DIR__ . '/../assets/uploads/histoire/' . $old;
                if (file_exists($file)) unlink($file);
            }
            db()->prepare("DELETE FROM evenements_histoire WHERE id = ?")->execute([$id]);
            journaliser('histoire_evenement_supprime', $adminCourant['id']);
        } catch (Throwable $e) {}
        header('Location: ' . BASE_URL . '/admin/histoire.php');
        exit;
    }

    /* ---- Enregistrer (ajout / modification) ---- */
    if ($formAction === 'enregistrer') {
        $id           = (int)($_POST['id'] ?? 0);
        $date_ev      = trim($_POST['date_evenement'] ?? '');
        $annee_tri    = (int)($_POST['annee_tri']     ?? 0);
        $titre        = trim($_POST['titre']          ?? '');
        $description  = trim($_POST['description']    ?? '');
        $localisation = trim($_POST['localisation']   ?? '');
        $puissance    = trim($_POST['puissance']      ?? '');
        $partenaire   = trim($_POST['partenaire']     ?? '');
        $financement  = trim($_POST['financement']    ?? '');
        $a_confirmer  = isset($_POST['a_confirmer']) ? 1 : 0;
        $ordre        = (int)($_POST['ordre']         ?? 0);

        /* Validation minimale */
        if ($date_ev === '' || $annee_tri === 0 || $titre === '') {
            $erreur = "La date, l'année de tri et le titre sont obligatoires.";
            $action = 'form';
        } else {
            /* Gestion de l'upload photo */
            $photo = $_POST['photo_actuelle'] ?? '';
            if (!empty($_FILES['photo_principale']['name'])) {
                $upload_dir = __DIR__ . '/../assets/uploads/histoire/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                $ext      = strtolower(pathinfo($_FILES['photo_principale']['name'], PATHINFO_EXTENSION));
                $allowed  = ['jpg','jpeg','png','webp'];
                $maxBytes = 3 * 1024 * 1024; // 3 Mo

                if (!in_array($ext, $allowed)) {
                    $erreur = "Format de photo non autorisé (jpg, jpeg, png, webp uniquement).";
                    $action = 'form';
                } elseif ($_FILES['photo_principale']['size'] > $maxBytes) {
                    $erreur = "Photo trop volumineuse (3 Mo maximum).";
                    $action = 'form';
                } else {
                    $newName = bin2hex(random_bytes(8)) . '.' . $ext;
                    if (move_uploaded_file($_FILES['photo_principale']['tmp_name'], $upload_dir . $newName)) {
                        /* Supprimer l'ancienne */
                        if ($photo && file_exists($upload_dir . $photo)) unlink($upload_dir . $photo);
                        $photo = $newName;
                    } else {
                        $erreur = "Impossible de déplacer le fichier uploadé.";
                        $action = 'form';
                    }
                }
            }

            if (!$erreur) {
                try {
                    if ($id) {
                        db()->prepare(
                            "UPDATE evenements_histoire
                             SET date_evenement=?, annee_tri=?, titre=?, description=?,
                                 localisation=?, puissance=?, partenaire=?, financement=?,
                                 photo_principale=?, a_confirmer=?, ordre=?
                             WHERE id=?"
                        )->execute([
                            $date_ev, $annee_tri, $titre, $description,
                            $localisation, $puissance, $partenaire, $financement,
                            $photo ?: null, $a_confirmer, $ordre,
                            $id
                        ]);
                        journaliser('histoire_evenement_modifie', $adminCourant['id']);
                    } else {
                        db()->prepare(
                            "INSERT INTO evenements_histoire
                             (date_evenement, annee_tri, titre, description,
                              localisation, puissance, partenaire, financement,
                              photo_principale, a_confirmer, ordre)
                             VALUES (?,?,?,?,?,?,?,?,?,?,?)"
                        )->execute([
                            $date_ev, $annee_tri, $titre, $description,
                            $localisation, $puissance, $partenaire, $financement,
                            $photo ?: null, $a_confirmer, $ordre
                        ]);
                        journaliser('histoire_evenement_cree', $adminCourant['id']);
                    }
                    header('Location: ' . BASE_URL . '/admin/histoire.php?success=1');
                    exit;
                } catch (Throwable $e) {
                    $erreur = "Enregistrement impossible : " . $e->getMessage();
                    $action = 'form';
                }
            }
        }
    }
}

/* ================================================================
   Charger un événement pour modification
   ================================================================ */
$item = [
    'id' => 0, 'date_evenement' => '', 'annee_tri' => '',
    'titre' => '', 'description' => '', 'localisation' => '',
    'puissance' => '', 'partenaire' => '', 'financement' => '',
    'photo_principale' => '', 'a_confirmer' => 0, 'ordre' => 0,
];
if ($action === 'modifier' && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM evenements_histoire WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_GET['id']]);
        $row = $stmt->fetch();
        if ($row) { $item = $row; $action = 'form'; }
    } catch (Throwable $e) {}
} elseif ($action === 'nouveau') {
    $action = 'form';
}

/* Après POST échoué : réinjecter les valeurs saisies */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'form') {
    foreach ($item as $k => $v) {
        if (isset($_POST[$k])) $item[$k] = $_POST[$k];
    }
}

require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">✅ Événement enregistré avec succès. <a href="<?= BASE_URL ?>/pages/histoire.php" target="_blank">Voir la timeline →</a></div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error">❌ <?= e($erreur) ?></div>
<?php endif; ?>

<?php if ($action === 'form'): ?>
<!-- =================== FORMULAIRE =================== -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $item['id'] ? 'Modifier l\'événement' : 'Nouvel événement' ?></h3>
        <a href="<?= BASE_URL ?>/admin/histoire.php" class="btn btn-ghost btn-sm">← Retour à la liste</a>
    </div>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action"    value="enregistrer">
        <input type="hidden" name="id"             value="<?= (int)$item['id'] ?>">
        <input type="hidden" name="photo_actuelle" value="<?= e($item['photo_principale'] ?? '') ?>">

        <!-- Dates -->
        <p class="form-section-title">📅 Date &amp; position dans la timeline</p>
        <div class="form-row">
            <div class="form-group">
                <label for="date_ev">Date affichée <span class="req">*</span></label>
                <input type="text" id="date_ev" name="date_evenement" class="form-control"
                       required placeholder="Ex : 25 octobre 1967, ou simplement 1967"
                       value="<?= e($item['date_evenement']) ?>">
                <small style="color:var(--gray-400)">Texte libre — s'affiche dans la timeline</small>
            </div>
            <div class="form-group">
                <label for="annee_tri">Année pour le tri <span class="req">*</span></label>
                <input type="number" id="annee_tri" name="annee_tri" class="form-control"
                       required min="1900" max="2100" style="max-width:160px;"
                       placeholder="1967"
                       value="<?= e($item['annee_tri']) ?>">
                <small style="color:var(--gray-400)">Entier utilisé pour l'ordre chronologique</small>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="ordre">Ordre d'affichage (même année)</label>
                <input type="number" id="ordre" name="ordre" class="form-control"
                       min="0" max="9999" style="max-width:120px;"
                       value="<?= (int)$item['ordre'] ?>">
                <small style="color:var(--gray-400)">0 = premier ; utile quand plusieurs événements partagent la même année</small>
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:4px;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="a_confirmer" value="1"
                           <?= (int)$item['a_confirmer'] ? 'checked' : '' ?>>
                    <span>Marquer comme « à confirmer »</span>
                </label>
            </div>
        </div>

        <!-- Contenu -->
        <p class="form-section-title" style="margin-top:8px;">📝 Contenu</p>
        <div class="form-group">
            <label for="titre">Titre <span class="req">*</span></label>
            <input type="text" id="titre" name="titre" class="form-control"
                   required maxlength="200"
                   placeholder="Ex : Inauguration du complexe de Boali I"
                   value="<?= e($item['titre']) ?>">
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control"
                      rows="5" placeholder="Détail de l'événement, contexte, impact…"><?= e($item['description']) ?></textarea>
        </div>

        <!-- Métadonnées techniques -->
        <p class="form-section-title" style="margin-top:8px;">⚡ Données techniques &amp; géographiques</p>
        <div class="form-row">
            <div class="form-group">
                <label for="localisation">Localisation</label>
                <input type="text" id="localisation" name="localisation" class="form-control"
                       maxlength="150" placeholder="Ex : Boali, 80 km de Bangui"
                       value="<?= e($item['localisation']) ?>">
            </div>
            <div class="form-group">
                <label for="puissance">Puissance / Capacité</label>
                <input type="text" id="puissance" name="puissance" class="form-control"
                       maxlength="50" placeholder="Ex : 18 MW, 15 MWc"
                       value="<?= e($item['puissance']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="partenaire">Partenaire(s)</label>
                <input type="text" id="partenaire" name="partenaire" class="form-control"
                       maxlength="150" placeholder="Ex : Banque mondiale, PNUD"
                       value="<?= e($item['partenaire']) ?>">
            </div>
            <div class="form-group">
                <label for="financement">Financement</label>
                <input type="text" id="financement" name="financement" class="form-control"
                       maxlength="150" placeholder="Ex : Aide bilatérale française"
                       value="<?= e($item['financement']) ?>">
            </div>
        </div>

        <!-- Photo -->
        <p class="form-section-title" style="margin-top:8px;">🖼️ Photo illustrative (optionnelle)</p>
        <?php if (!empty($item['photo_principale'])): ?>
            <div style="margin-bottom:12px;">
                <img src="<?= BASE_URL ?>/assets/uploads/histoire/<?= e($item['photo_principale']) ?>"
                     alt="Photo actuelle"
                     style="max-height:160px;border-radius:var(--radius-md);border:1px solid var(--border);">
                <p style="font-size:.8rem;color:var(--gray-400);margin-top:6px;">
                    Photo actuelle — chargez-en une nouvelle pour la remplacer.
                </p>
            </div>
        <?php endif; ?>
        <div class="form-group">
            <label for="photo_principale">Télécharger une photo</label>
            <input type="file" id="photo_principale" name="photo_principale"
                   class="form-control" accept="image/jpeg,image/png,image/webp">
            <small style="color:var(--gray-400)">JPG, PNG ou WebP · 3 Mo max</small>
        </div>

        <div class="flex gap-8" style="margin-top:20px;">
            <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/histoire.php" class="btn btn-ghost">Annuler</a>
            <?php if ($item['id']): ?>
                <a href="<?= BASE_URL ?>/pages/histoire.php" target="_blank"
                   class="btn btn-ghost btn-sm">👁 Voir la timeline</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php else: ?>
<!-- =================== LISTE =================== -->
<?php
$liste = [];
try {
    $liste = db()->query(
        "SELECT id, date_evenement, annee_tri, titre, localisation, a_confirmer, ordre
         FROM evenements_histoire
         ORDER BY ordre ASC, annee_tri ASC"
    )->fetchAll();
} catch (Throwable $e) {}
?>

<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Événements de la timeline</h3>
        <div class="flex gap-8">
            <a href="<?= BASE_URL ?>/pages/histoire.php" target="_blank"
               class="btn btn-ghost btn-sm">👁 Voir la page</a>
            <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouvel événement</a>
        </div>
    </div>

    <p style="font-size:.85rem;color:var(--gray-500);margin-bottom:16px;">
        Ces événements s'affichent sur la page <strong>« Histoire »</strong> sous forme de timeline interactive.
        L'ordre est défini par <em>Ordre</em> puis <em>Année de tri</em>.
    </p>

    <?php if (empty($liste)): ?>
        <div class="alert alert-info">
            Aucun événement enregistré.
            <a href="?action=nouveau">Créer le premier événement →</a>
        </div>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:60px;">Ordre</th>
                <th style="width:110px;">Date</th>
                <th>Titre</th>
                <th>Lieu</th>
                <th style="width:110px;">Statut</th>
                <th style="width:160px;"></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($liste as $ev): ?>
            <tr>
                <td style="font-family:var(--font-data);color:var(--gray-400);text-align:center;">
                    <?= (int)$ev['ordre'] ?>
                </td>
                <td style="font-family:var(--font-data);font-size:.88rem;white-space:nowrap;">
                    <?= e($ev['date_evenement']) ?>
                </td>
                <td><strong><?= e($ev['titre']) ?></strong></td>
                <td style="font-size:.85rem;color:var(--gray-500);">
                    <?= e($ev['localisation']) ?>
                </td>
                <td>
                    <?php if ((int)$ev['a_confirmer']): ?>
                        <span class="badge badge-confirm">À confirmer</span>
                    <?php else: ?>
                        <span class="badge badge-service">Confirmé</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="action-icons">
                        <a href="?action=modifier&id=<?= (int)$ev['id'] ?>">Modifier</a>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Supprimer cet événement définitivement ?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id"          value="<?= (int)$ev['id'] ?>">
                            <button type="submit" class="danger">Supprimer</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p style="font-size:.8rem;color:var(--gray-400);margin-top:12px;">
        <?= count($liste) ?> événement<?= count($liste) > 1 ? 's' : '' ?> au total.
    </p>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
