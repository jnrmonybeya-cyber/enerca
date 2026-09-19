<?php
/**
 * ENERCA — Admin : Gestion des infrastructures
 * CRUD complet + upload photo principale + galerie multi-photos
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';
$activeMenu = 'infrastructures';

$types  = [
    'hydroelectrique'  => 'Hydroélectricité',
    'solaire'          => 'Solaire',
    'solaire_stockage' => 'Solaire + stockage',
    'thermique'        => 'Thermique',
    'reseau'           => 'Réseau',
    'centre_province'  => 'Centre de province',
    'barrage'          => 'Barrage',
];
$statuts = [
    'en_service'      => 'En service',
    'en_construction' => 'En construction',
    'en_projet'       => 'En projet',
    'a_confirmer'     => 'À confirmer',
];

$uploadDir  = __DIR__ . '/../assets/uploads/infrastructures/';
$uploadBase = BASE_URL . '/assets/uploads/infrastructures/';

/* ------------------------------------------------------------------ *
 *  Helpers                                                            *
 * ------------------------------------------------------------------ */
function slugifyInfra(string $t): string {
    $t = iconv('UTF-8', 'ASCII//TRANSLIT', $t) ?: $t;
    return trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $t)), '-');
}

/**
 * Sauvegarde un fichier uploadé dans $uploadDir.
 * Retourne le nom de fichier ou null en cas d'erreur.
 */
function sauvegarderPhoto(array $file, string $uploadDir, string $prefix = 'infra'): ?string {
    $maxSize  = 5 * 1024 * 1024; // 5 Mo
    $mimes    = ['image/jpeg', 'image/png', 'image/webp'];
    $exts     = ['jpg', 'jpeg', 'png', 'webp'];

    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > $maxSize)         return null;

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $exts, true))     return null;

    // Vérification MIME réelle
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    if (!in_array($finfo->file($file['tmp_name']), $mimes, true)) return null;

    $nom = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $nom)) return null;
    return $nom;
}

$erreur = null;
$action = $_GET['action'] ?? 'liste';

/* ================================================================== *
 *  POST — enregistrer (créer ou modifier)                            *
 * ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();

    $id               = (int)($_POST['id'] ?? 0);
    $nom              = trim($_POST['nom']              ?? '');
    // Type principal = premier type coché (obligatoire)
    $typesChoisis     = $_POST['types'] ?? [];   // tableau de types cochés
    $typesChoisis     = array_values(array_filter(array_intersect($typesChoisis, array_keys($types))));
    $typePrincipal    = $typesChoisis[0] ?? '';
    $typesSup         = count($typesChoisis) > 1
                        ? json_encode(array_slice($typesChoisis, 1))
                        : null;
    $puissanceLibelle = trim($_POST['puissance_libelle']?? '');
    $localisation     = trim($_POST['localisation']     ?? '');
    $statut           = $_POST['statut']                ?? 'a_confirmer';
    $description      = trim($_POST['description']      ?? '');
    $latitude         = $_POST['latitude']  !== '' ? (float)$_POST['latitude']  : null;
    $longitude        = $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;
    $dateMES          = $_POST['date_mise_en_service']  !== '' ? $_POST['date_mise_en_service'] : null;
    $legendes         = $_POST['legende']               ?? [];
    /* Nouvelles colonnes techniques */
    $pwInst  = $_POST['puissance_installee_mw']  !== '' ? (float)$_POST['puissance_installee_mw']  : null;
    $pwDispo = $_POST['puissance_disponible_mw'] !== '' ? (float)$_POST['puissance_disponible_mw'] : null;
    $nbGroupes= $_POST['nb_groupes'] !== '' ? (int)$_POST['nb_groupes'] : null;
    $detailsTech = trim($_POST['details_techniques'] ?? '');
    $detailsBarrage = trim($_POST['details_barrage'] ?? '');
    $interconnexions = trim($_POST['interconnexions'] ?? '');

    if ($nom === '' || $typePrincipal === '') {
        $erreur = "Merci de renseigner un nom et au moins un type.";
        $action = $id ? 'modifier' : 'nouveau';
    } else {
        try {
            /* -- Photo principale ----------------------------------------- */
            $photoNouvelle = null;
            if (!empty($_FILES['photo_principale']['name'])) {
                $photoNouvelle = sauvegarderPhoto($_FILES['photo_principale'], $uploadDir, 'main');
                if (!$photoNouvelle) $erreur = "Photo principale : format invalide ou taille > 5 Mo.";
            }

            if (!$erreur) {
                if ($id) {
                    /* -- UPDATE -------------------------------------------- */
                    if ($photoNouvelle) {
                        $ancien = db()->prepare("SELECT photo_principale FROM infrastructures WHERE id=?");
                        $ancien->execute([$id]);
                        $ancienNom = $ancien->fetchColumn();
                        if ($ancienNom && file_exists($uploadDir . $ancienNom)) @unlink($uploadDir . $ancienNom);
                        $stmt = db()->prepare(
                            "UPDATE infrastructures SET nom=?,type=?,types_supplementaires=?,
                             puissance_libelle=?,puissance_installee_mw=?,puissance_disponible_mw=?,
                             nb_groupes=?,details_techniques=?,details_barrage=?,interconnexions=?,
                             localisation=?,statut=?,description=?,
                             latitude=?,longitude=?,date_mise_en_service=?,photo_principale=? WHERE id=?"
                        );
                        $stmt->execute([$nom,$typePrincipal,$typesSup,
                            $puissanceLibelle?:null,$pwInst,$pwDispo,
                            $nbGroupes,$detailsTech?:null,$detailsBarrage?:null,$interconnexions?:null,
                            $localisation?:null,$statut,$description?:null,
                            $latitude,$longitude,$dateMES,$photoNouvelle,$id]);
                    } else {
                        $stmt = db()->prepare(
                            "UPDATE infrastructures SET nom=?,type=?,types_supplementaires=?,
                             puissance_libelle=?,puissance_installee_mw=?,puissance_disponible_mw=?,
                             nb_groupes=?,details_techniques=?,details_barrage=?,interconnexions=?,
                             localisation=?,statut=?,description=?,
                             latitude=?,longitude=?,date_mise_en_service=? WHERE id=?"
                        );
                        $stmt->execute([$nom,$typePrincipal,$typesSup,
                            $puissanceLibelle?:null,$pwInst,$pwDispo,
                            $nbGroupes,$detailsTech?:null,$detailsBarrage?:null,$interconnexions?:null,
                            $localisation?:null,$statut,$description?:null,
                            $latitude,$longitude,$dateMES,$id]);
                    }
                } else {
                    /* -- INSERT -------------------------------------------- */
                    $slug = slugifyInfra($nom) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                    $stmt = db()->prepare(
                        "INSERT INTO infrastructures
                            (nom,slug,type,types_supplementaires,puissance_libelle,
                             puissance_installee_mw,puissance_disponible_mw,nb_groupes,
                             details_techniques,details_barrage,interconnexions,
                             localisation,statut,description,latitude,longitude,
                             date_mise_en_service,photo_principale)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
                    );
                    $stmt->execute([$nom,$slug,$typePrincipal,$typesSup,
                        $puissanceLibelle?:null,$pwInst,$pwDispo,$nbGroupes,
                        $detailsTech?:null,$detailsBarrage?:null,$interconnexions?:null,
                        $localisation?:null,$statut,$description?:null,
                        $latitude,$longitude,$dateMES,$photoNouvelle]);
                    $id = (int)db()->lastInsertId();
                }

                /* -- Photos galerie ---------------------------------------- */
                if (!empty($_FILES['photos_galerie']['name'][0])) {
                    $files = $_FILES['photos_galerie'];
                    $count = count($files['name']);
                    $stmtO = db()->prepare("SELECT COALESCE(MAX(ordre),0) FROM infrastructure_photos WHERE infra_id=?");
                    $stmtO->execute([$id]);
                    $maxOrdre = (int)$stmtO->fetchColumn();
                    $stmtIns = db()->prepare(
                        "INSERT INTO infrastructure_photos (infra_id, fichier, legende, ordre) VALUES (?,?,?,?)"
                    );
                    for ($i = 0; $i < $count; $i++) {
                        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                        $fichierUn = ['name'=>$files['name'][$i],'type'=>$files['type'][$i],
                            'tmp_name'=>$files['tmp_name'][$i],'error'=>$files['error'][$i],'size'=>$files['size'][$i]];
                        $nom_f = sauvegarderPhoto($fichierUn, $uploadDir, 'gal');
                        if ($nom_f) {
                            $leg = trim($legendes[$i] ?? '');
                            $stmtIns->execute([$id, $nom_f, $leg ?: null, ++$maxOrdre]);
                        }
                    }
                }

                /* -- Légendes existantes ----------------------------------- */
                if (!empty($_POST['legende_existante'])) {
                    $stmtLeg = db()->prepare("UPDATE infrastructure_photos SET legende=? WHERE id=? AND infra_id=?");
                    foreach ($_POST['legende_existante'] as $pid => $leg) {
                        $stmtLeg->execute([trim($leg) ?: null, (int)$pid, $id]);
                    }
                }

                journaliser('infrastructure_enregistree', $adminCourant['id']);
                header('Location: ' . BASE_URL . '/admin/infrastructures.php?success=1'); exit;
            }
        } catch (Throwable $e) {
            $erreur = "Enregistrement impossible : " . $e->getMessage();
            $action = $id ? 'modifier' : 'nouveau';
        }
    }
}

/* ================================================================== *
 *  POST — supprimer une photo de galerie                             *
 * ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer_photo') {
    csrf_verify();
    $pid    = (int)$_POST['photo_id'];
    $infraId = (int)$_POST['infra_id'];
    try {
        $row = db()->prepare("SELECT fichier FROM infrastructure_photos WHERE id=? AND infra_id=?");
        $row->execute([$pid, $infraId]);
        $fich = $row->fetchColumn();
        if ($fich && file_exists($uploadDir . $fich)) @unlink($uploadDir . $fich);
        db()->prepare("DELETE FROM infrastructure_photos WHERE id=?")->execute([$pid]);
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/infrastructures.php?action=modifier&id=' . $infraId . '&success=photo_sup'); exit;
}

/* ================================================================== *
 *  POST — supprimer une infrastructure                               *
 * ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    $idSuppr = (int)$_POST['id'];
    try {
        // Supprimer les fichiers physiques
        $photos = db()->prepare("SELECT fichier FROM infrastructure_photos WHERE infra_id=?");
        $photos->execute([$idSuppr]);
        foreach ($photos->fetchAll() as $p) {
            if (file_exists($uploadDir . $p['fichier'])) @unlink($uploadDir . $p['fichier']);
        }
        $main = db()->prepare("SELECT photo_principale FROM infrastructures WHERE id=?");
        $main->execute([$idSuppr]);
        $mainFich = $main->fetchColumn();
        if ($mainFich && file_exists($uploadDir . $mainFich)) @unlink($uploadDir . $mainFich);

        db()->prepare("DELETE FROM infrastructures WHERE id=?")->execute([$idSuppr]);
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/infrastructures.php'); exit;
}

/* ================================================================== *
 *  Chargement formulaire modifier                                    *
 * ================================================================== */
$item = ['id'=>0,'nom'=>'','type'=>'','types_supplementaires'=>null,'puissance_libelle'=>'','localisation'=>'',
         'puissance_installee_mw'=>'','puissance_disponible_mw'=>'','nb_groupes'=>'',
         'details_techniques'=>'','details_barrage'=>'','interconnexions'=>'',
         'statut'=>'a_confirmer','description'=>'','latitude'=>'','longitude'=>'',
         'date_mise_en_service'=>'','photo_principale'=>''];
$galerie = [];

if (($action === 'modifier') && !empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT * FROM infrastructures WHERE id=?");
        $stmt->execute([(int)$_GET['id']]);
        $found = $stmt->fetch();
        if ($found) {
            $item = $found;
            $stmtG = db()->prepare("SELECT * FROM infrastructure_photos WHERE infra_id=? ORDER BY ordre ASC");
            $stmtG->execute([$item['id']]);
            $galerie = $stmtG->fetchAll();
        } else {
            $action = 'liste';
        }
    } catch (Throwable $e) { $action = 'liste'; }
}

/* Calcul des types cochés pour pré-remplir les checkboxes */
$typesCochesActuels = [$item['type']];
if (!empty($item['types_supplementaires'])) {
    $extra = json_decode($item['types_supplementaires'], true) ?? [];
    $typesCochesActuels = array_unique(array_merge($typesCochesActuels, $extra));
}
/* Après POST échoué : relire les types depuis $_POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typesCochesActuels = $_POST['types'] ?? [];
}

if ($action === 'nouveau') {
    $pageTitle = 'Nouvelle infrastructure';
} elseif ($action === 'modifier') {
    $pageTitle = 'Modifier — ' . e($item['nom']);
} else {
    $pageTitle = 'Infrastructures';
}
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <?= $_GET['success'] === 'photo_sup' ? '✔ Photo supprimée.' : '✔ Infrastructure enregistrée avec succès.' ?>
    </div>
<?php endif; ?>
<?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>

<?php /* ================================================================ *
       *  FORMULAIRE (nouveau / modifier)                                *
       * ================================================================ */ ?>
<?php if ($action === 'nouveau' || $action === 'modifier'): ?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;"><?= $action === 'nouveau' ? 'Nouvelle infrastructure' : 'Modifier l\'infrastructure' ?></h3>
        <a href="<?= BASE_URL ?>/admin/infrastructures.php" class="btn btn-ghost btn-sm">← Retour à la liste</a>
    </div>

    <form method="post" enctype="multipart/form-data" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

        <?php /* --- Infos générales --- */ ?>
        <h4 class="form-section-title">Informations générales</h4>
        <div class="form-row">
            <div class="form-group">
                <label>Nom <span class="req">*</span></label>
                <input type="text" name="nom" class="form-control" required value="<?= e($item['nom']) ?>">
            </div>
            <div class="form-group">
                <label>Type(s) de site <span class="req">*</span></label>
                <p class="form-hint" style="margin-bottom:10px;">
                    Cochez un ou plusieurs types. Le <strong>premier coché</strong> sera le type principal.<br>
                    Un site coché sur plusieurs types apparaîtra dans chaque onglet correspondant.
                </p>
                <div class="infra-type-checks">
                    <?php
                    $typesEmojis = [
                        'hydroelectrique'  => '💧',
                        'solaire'          => '☀️',
                        'solaire_stockage' => '🔋',
                        'thermique'        => '🔥',
                        'reseau'           => '🔌',
                        'centre_province'  => '🏙️',
                        'barrage'          => '🌊',
                    ];
                    foreach ($types as $tk => $tl):
                        $checked = in_array($tk, $typesCochesActuels) ? 'checked' : '';
                    ?>
                        <label class="type-check-label <?= $checked ? 'is-checked' : '' ?>">
                            <input type="checkbox" name="types[]" value="<?= $tk ?>"
                                   <?= $checked ?>
                                   onchange="syncTypeChecks(this)">
                            <span class="type-check-icon"><?= $typesEmojis[$tk] ?? '' ?></span>
                            <?= e($tl) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="infra-type-principal-hint" id="type-principal-hint"></p>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Puissance (libellé)</label>
                <input type="text" name="puissance_libelle" class="form-control"
                       placeholder="ex: 15 MWc, À confirmer"
                       value="<?= e($item['puissance_libelle'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control">
                    <?php foreach ($statuts as $k => $l): ?>
                        <option value="<?= $k ?>" <?= $item['statut']===$k ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Localisation</label>
                <input type="text" name="localisation" class="form-control"
                       value="<?= e($item['localisation'] ?? '') ?>"
                       placeholder="ex: Boali, préfecture de l'Ombella-Mpoko">
            </div>
            <div class="form-group">
                <label>Date de mise en service</label>
                <input type="date" name="date_mise_en_service" class="form-control"
                       value="<?= e($item['date_mise_en_service'] ?? '') ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Latitude</label>
                <input type="text" name="latitude" class="form-control"
                       placeholder="ex: 4.8330" value="<?= e((string)($item['latitude'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label>Longitude</label>
                <input type="text" name="longitude" class="form-control"
                       placeholder="ex: 18.1170" value="<?= e((string)($item['longitude'] ?? '')) ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="4"><?= e($item['description'] ?? '') ?></textarea>
        </div>

        <?php /* --- Données techniques --- */ ?>
        <h4 class="form-section-title" style="margin-top:28px;">⚙️ Données techniques</h4>
        <p class="form-hint">Ces informations apparaissent dans la fiche détail et sur la carte interactive.</p>

        <div class="form-row">
            <div class="form-group">
                <label>Puissance installée (MW)</label>
                <input type="number" name="puissance_installee_mw" class="form-control"
                       step="0.001" min="0" placeholder="ex: 9.75"
                       value="<?= e((string)($item['puissance_installee_mw'] ?? '')) ?>">
                <span class="form-hint">Capacité nominale totale</span>
            </div>
            <div class="form-group">
                <label>Puissance disponible (MW)</label>
                <input type="number" name="puissance_disponible_mw" class="form-control"
                       step="0.001" min="0" placeholder="ex: 8.50"
                       value="<?= e((string)($item['puissance_disponible_mw'] ?? '')) ?>">
                <span class="form-hint">Capacité réellement mobilisable</span>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Nombre de groupes / unités</label>
                <input type="number" name="nb_groupes" class="form-control"
                       step="1" min="0" style="max-width:140px;" placeholder="ex: 5"
                       value="<?= e((string)($item['nb_groupes'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label>Puissance (libellé libre)</label>
                <input type="text" name="puissance_libelle" class="form-control"
                       placeholder="ex: 15 MWc, À confirmer"
                       value="<?= e($item['puissance_libelle'] ?? '') ?>">
                <span class="form-hint">Affiché si les champs MW ci-dessus sont vides</span>
            </div>
        </div>

        <div class="form-group">
            <label>Détails techniques</label>
            <textarea name="details_techniques" class="form-control" rows="3"
                      placeholder="Nombre de modules PV, capacité BESS, détail des groupes…"><?= e($item['details_techniques'] ?? '') ?></textarea>
            <span class="form-hint">Ex : 33 432 modules PV, 12 onduleurs, 30 MWh stockage batteries Lithium</span>
        </div>

        <div class="form-group">
            <label>Barrage / ouvrage de retenue</label>
            <textarea name="details_barrage" class="form-control" rows="3"
                      placeholder="Longueur, hauteur, capacité du lac, date de mise en service…"><?= e($item['details_barrage'] ?? '') ?></textarea>
            <span class="form-hint">Ex : Barrage Boali 3 — 730 m de long, 30 m de haut, lac 250 millions m³</span>
        </div>

        <div class="form-group">
            <label>Interconnexions</label>
            <textarea name="interconnexions" class="form-control" rows="2"
                      placeholder="Liaisons avec d'autres réseaux ou postes…"><?= e($item['interconnexions'] ?? '') ?></textarea>
        </div>

        <?php /* --- Photo principale --- */ ?>
        <h4 class="form-section-title" style="margin-top:28px;">Photo principale</h4>
        <div class="form-row" style="align-items:start;">
            <div class="form-group">
                <label>Choisir une photo <span style="color:var(--gray-400);font-weight:400;">(JPG / PNG / WebP, max 5 Mo)</span></label>
                <input type="file" name="photo_principale" class="form-control" accept="image/jpeg,image/png,image/webp"
                       id="previewInput" onchange="previewPhoto(this,'previewMain')">
                <span class="form-hint">Cette image sera affichée en vignette sur la carte et dans la fiche détail.</span>
            </div>
            <div class="form-group" style="display:flex;align-items:center;justify-content:center;">
                <?php if (!empty($item['photo_principale'])): ?>
                    <img id="previewMain"
                         src="<?= $uploadBase . e($item['photo_principale']) ?>"
                         alt="Photo principale actuelle"
                         style="max-height:140px;border-radius:8px;border:1px solid var(--border);object-fit:cover;">
                <?php else: ?>
                    <img id="previewMain" src="#" alt=""
                         style="display:none;max-height:140px;border-radius:8px;border:1px solid var(--border);object-fit:cover;">
                    <span id="previewPlaceholder" style="color:var(--gray-400);font-size:0.85rem;">Aucune photo</span>
                <?php endif; ?>
            </div>
        </div>

        <?php /* --- Galerie --- */ ?>
        <h4 class="form-section-title" style="margin-top:28px;">Galerie de photos</h4>

        <?php if (!empty($galerie)): ?>
        <div class="infra-gallery-admin" style="margin-bottom:24px;">
            <?php foreach ($galerie as $ph): ?>
            <div class="infra-gallery-thumb">
                <img src="<?= $uploadBase . e($ph['fichier']) ?>" alt="<?= e($ph['legende'] ?? '') ?>">
                <input type="text" name="legende_existante[<?= $ph['id'] ?>]"
                       class="form-control" style="margin-top:6px;font-size:0.82rem;"
                       placeholder="Légende (facultatif)"
                       value="<?= e($ph['legende'] ?? '') ?>">
                <form method="post" style="margin-top:6px;"
                      onsubmit="return confirm('Supprimer cette photo ?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="supprimer_photo">
                    <input type="hidden" name="photo_id"   value="<?= (int)$ph['id'] ?>">
                    <input type="hidden" name="infra_id"   value="<?= (int)$item['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger-outline" style="width:100%;">🗑 Supprimer</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="form-group">
            <label>Ajouter des photos à la galerie <span style="color:var(--gray-400);font-weight:400;">(sélection multiple possible)</span></label>
            <input type="file" name="photos_galerie[]" class="form-control"
                   accept="image/jpeg,image/png,image/webp" multiple
                   id="galerieInput" onchange="previewGalerie(this)">
            <div id="galeriePreview" style="display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;"></div>
            <div id="legendeInputs" style="margin-top:12px;"></div>
        </div>

        <div class="flex gap-8" style="margin-top:8px;">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/infrastructures.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>

<style>
/* Cases à cocher multi-type */
.infra-type-checks {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 8px;
}
.type-check-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;
    border: 1.5px solid var(--border);
    border-radius: 100px;
    cursor: pointer;
    font-size: .88rem;
    font-weight: 500;
    color: var(--text-muted);
    background: var(--white);
    transition: border-color .15s, color .15s, background .15s;
    user-select: none;
}
.type-check-label input[type="checkbox"] {
    display: none; /* remplacé par le style visuel */
}
.type-check-label.is-checked {
    border-color: var(--blue-700);
    background: var(--blue-700);
    color: #fff;
}
.type-check-label.is-principal {
    border-color: var(--gold-600);
    background: var(--gold-600);
    color: #fff;
}
.type-check-icon { font-size: 1.1em; }
.infra-type-principal-hint {
    font-size: .8rem;
    color: var(--text-muted);
    min-height: 1.2em;
    margin: 0;
}
</style>

<script>
function previewPhoto(input, targetId) {
    const img = document.getElementById(targetId);
    const ph  = document.getElementById('previewPlaceholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { img.src = e.target.result; img.style.display = 'block'; if(ph) ph.style.display='none'; };
        reader.readAsDataURL(input.files[0]);
    }
}

function previewGalerie(input) {
    const previewBox = document.getElementById('galeriePreview');
    const legendeBox = document.getElementById('legendeInputs');
    previewBox.innerHTML = '';
    legendeBox.innerHTML = '';
    Array.from(input.files).forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = e => {
            const wrap = document.createElement('div');
            const img  = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:120px;height:90px;object-fit:cover;border-radius:6px;border:1px solid var(--border)';
            wrap.appendChild(img);
            previewBox.appendChild(wrap);
        };
        reader.readAsDataURL(file);
        const legWrap = document.createElement('div');
        legWrap.style.cssText = 'margin-bottom:8px;';
        legWrap.innerHTML = `<label style="font-size:.82rem;color:var(--gray-600);">Légende photo ${i+1}</label>
            <input type="text" name="legende[${i}]" class="form-control" style="font-size:.85rem;" placeholder="Facultatif">`;
        legendeBox.appendChild(legWrap);
    });
}

/* --- Synchronisation visuelle des cases à cocher --- */
function syncTypeChecks(checkbox) {
    const label = checkbox.closest('.type-check-label');
    if (checkbox.checked) {
        label.classList.add('is-checked');
    } else {
        label.classList.remove('is-checked', 'is-principal');
    }
    updatePrincipalHint();
}

function updatePrincipalHint() {
    const checked = document.querySelectorAll('.infra-type-checks input[type="checkbox"]:checked');
    const hint    = document.getElementById('type-principal-hint');

    // Remettre à zéro la couleur "principal"
    document.querySelectorAll('.type-check-label').forEach(l => l.classList.remove('is-principal'));

    if (checked.length === 0) {
        hint.textContent = '';
        return;
    }

    // Le premier coché est le type principal → couleur or
    const firstLabel = checked[0].closest('.type-check-label');
    firstLabel.classList.remove('is-checked');
    firstLabel.classList.add('is-principal');

    if (checked.length === 1) {
        hint.textContent = `Type principal : ${firstLabel.textContent.trim()}`;
    } else {
        const autres = Array.from(checked).slice(1).map(cb => cb.closest('.type-check-label').textContent.trim());
        hint.textContent = `Type principal : ${firstLabel.textContent.trim()} · Supplémentaires : ${autres.join(', ')}`;
    }
}

/* Validation : au moins un type coché avant soumission */
document.querySelector('form').addEventListener('submit', function(e) {
    const checked = document.querySelectorAll('.infra-type-checks input[type="checkbox"]:checked');
    if (checked.length === 0) {
        e.preventDefault();
        alert('Merci de sélectionner au moins un type de site.');
    }
});

// Init au chargement
document.addEventListener('DOMContentLoaded', updatePrincipalHint);
</script>

<?php /* ================================================================ *
       *  LISTE                                                           *
       * ================================================================ */ ?>
<?php else:
    $liste = [];
    try { $liste = db()->query("SELECT * FROM infrastructures ORDER BY nom ASC")->fetchAll(); } catch (Throwable $e) {}
?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Toutes les infrastructures</h3>
        <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Nouvelle infrastructure</a>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:70px;">Photo</th>
                <th>Nom</th>
                <th>Type</th>
                <th>Puissance</th>
                <th>Localisation</th>
                <th>Statut</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($liste)): ?>
            <tr><td colspan="7" style="color:var(--gray-400);">Aucune infrastructure enregistrée.</td></tr>
        <?php else: foreach ($liste as $i):
            $badgeCls = ['en_service'=>'badge-service','en_construction'=>'badge-construction',
                         'en_projet'=>'badge-projet','a_confirmer'=>'badge-confirm'][$i['statut']] ?? 'badge-confirm';
        ?>
            <tr>
                <td>
                    <?php if (!empty($i['photo_principale'])): ?>
                        <img src="<?= $uploadBase . e($i['photo_principale']) ?>"
                             alt=""
                             style="width:56px;height:42px;object-fit:cover;border-radius:4px;border:1px solid var(--border);">
                    <?php else: ?>
                        <div style="width:56px;height:42px;background:var(--bg-alt);border-radius:4px;
                                    display:flex;align-items:center;justify-content:center;
                                    color:var(--gray-400);font-size:1.2rem;">🏗</div>
                    <?php endif; ?>
                </td>
                <td><strong><?= e($i['nom']) ?></strong></td>
                <td><?= e($types[$i['type']] ?? $i['type']) ?></td>
                <td><?= e($i['puissance_libelle'] ?? '—') ?></td>
                <td style="font-size:0.85rem;color:var(--gray-600);"><?= e($i['localisation'] ?? '—') ?></td>
                <td><span class="badge <?= $badgeCls ?>"><?= e($statuts[$i['statut']] ?? $i['statut']) ?></span></td>
                <td>
                    <div class="action-icons">
                        <a href="?action=modifier&id=<?= (int)$i['id'] ?>" title="Modifier">✏️ Modifier</a>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Supprimer « <?= e(addslashes($i['nom'])) ?> » et toutes ses photos ?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                            <button type="submit" class="danger">🗑 Supprimer</button>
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
