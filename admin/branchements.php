<?php
/**
 * ENERCA — Admin : Gestion de la page Branchements
 * Permet de modifier les types de branchement, les statistiques
 * d'abonnés et les textes de la page publique.
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'branchements';
$pageTitle  = 'Branchements';

/* ================================================================
   Constantes de navigation par onglet
   ================================================================ */
$onglets = [
    'types'    => ['label' => 'Types de branchement', 'icon' => '🔌'],
    'abonnes'  => ['label' => 'Statistiques abonnés',  'icon' => '👥'],
    'page'     => ['label' => 'Textes de la page',     'icon' => '✏️'],
];
$onglet = $_GET['onglet'] ?? 'types';
if (!array_key_exists($onglet, $onglets)) $onglet = 'types';

/* ================================================================
   ACTIONS POST
   ================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['form_action'] ?? '';

    /* ---- Types de branchement ---- */
    if ($action === 'type_save') {
        $id            = (int)($_POST['id'] ?? 0);
        $code          = trim($_POST['code']           ?? '');
        $nom           = trim($_POST['nom']            ?? '');
        $description   = trim($_POST['description']    ?? '');
        $fonctionnement= trim($_POST['fonctionnement'] ?? '');
        $avantages     = trim($_POST['avantages']      ?? '');
        $conditions    = trim($_POST['conditions']     ?? '');
        $icone         = trim($_POST['icone']          ?? '⚡');
        $couleur       = trim($_POST['couleur']        ?? '#1a4e8a');
        $ordre         = (int)($_POST['ordre']         ?? 0);
        $actif         = isset($_POST['actif']) ? 1 : 0;

        if ($nom && $code && $description && $fonctionnement) {
            try {
                if ($id) {
                    db()->prepare("UPDATE branchements_types SET
                        code=?, nom=?, description=?, fonctionnement=?,
                        avantages=?, conditions=?, icone=?, couleur=?,
                        ordre=?, actif=? WHERE id=?
                    ")->execute([$code,$nom,$description,$fonctionnement,
                                 $avantages,$conditions,$icone,$couleur,$ordre,$actif,$id]);
                    journaliser("branchement_type_modifie:$id", $adminCourant['id']);
                } else {
                    db()->prepare("INSERT INTO branchements_types
                        (code,nom,description,fonctionnement,avantages,conditions,icone,couleur,ordre,actif)
                        VALUES (?,?,?,?,?,?,?,?,?,?)
                    ")->execute([$code,$nom,$description,$fonctionnement,
                                 $avantages,$conditions,$icone,$couleur,$ordre,$actif]);
                    journaliser('branchement_type_cree', $adminCourant['id']);
                }
            } catch (Throwable $e) { /* code existant → ignorer */ }
        }
        header('Location: ' . BASE_URL . '/admin/branchements.php?onglet=types&ok=1');
        exit;
    }

    if ($action === 'type_supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            try {
                db()->prepare("DELETE FROM branchements_types WHERE id=?")->execute([$id]);
                journaliser("branchement_type_supprime:$id", $adminCourant['id']);
            } catch (Throwable $e) {}
        }
        header('Location: ' . BASE_URL . '/admin/branchements.php?onglet=types');
        exit;
    }

    /* ---- Abonnés ---- */
    if ($action === 'abonne_save') {
        $id        = (int)($_POST['id']      ?? 0);
        $type_code = trim($_POST['type_code']  ?? '');
        $localite  = trim($_POST['localite']   ?? '');
        $zone      = trim($_POST['zone']       ?? '');
        $nb_cpt    = (int)($_POST['nb_compteurs'] ?? 0);
        $nb_dir    = (int)($_POST['nb_directs']   ?? 0);
        $total     = (int)($_POST['total']        ?? 0);
        $mois      = trim($_POST['mois_reference'] ?? '');

        if ($type_code && $localite && $mois) {
            try {
                if ($id) {
                    db()->prepare("UPDATE branchements_abonnes SET
                        type_code=?, localite=?, zone=?, nb_compteurs=?,
                        nb_directs=?, total=?, mois_reference=? WHERE id=?
                    ")->execute([$type_code,$localite,$zone ?: null,$nb_cpt,$nb_dir,$total,$mois,$id]);
                } else {
                    db()->prepare("INSERT INTO branchements_abonnes
                        (type_code,localite,zone,nb_compteurs,nb_directs,total,mois_reference)
                        VALUES (?,?,?,?,?,?,?)
                    ")->execute([$type_code,$localite,$zone ?: null,$nb_cpt,$nb_dir,$total,$mois]);
                }
                journaliser('branchement_abonne_save', $adminCourant['id']);
            } catch (Throwable $e) {}
        }
        header('Location: ' . BASE_URL . '/admin/branchements.php?onglet=abonnes&ok=1');
        exit;
    }

    if ($action === 'abonne_supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            try {
                db()->prepare("DELETE FROM branchements_abonnes WHERE id=?")->execute([$id]);
            } catch (Throwable $e) {}
        }
        header('Location: ' . BASE_URL . '/admin/branchements.php?onglet=abonnes');
        exit;
    }

    /* ---- Paramètres page ---- */
    if ($action === 'page_save') {
        $champs = ['intro_titre','intro_texte','contact_texte','mois_reference'];
        try {
            $stmt = db()->prepare(
                "INSERT INTO branchements_page (cle, valeur) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), updated_at = CURRENT_TIMESTAMP"
            );
            foreach ($champs as $cle) {
                $val = trim($_POST[$cle] ?? '');
                $stmt->execute([$cle, $val]);
            }
            journaliser('branchement_page_save', $adminCourant['id']);
        } catch (Throwable $e) {}
        header('Location: ' . BASE_URL . '/admin/branchements.php?onglet=page&ok=1');
        exit;
    }
}

/* ================================================================
   CHARGEMENT DES DONNÉES
   ================================================================ */
$types   = [];
$abonnes = [];
$params  = [];
$typesCodes = [];

try {
    $types   = db()->query("SELECT * FROM branchements_types ORDER BY ordre ASC")->fetchAll();
    $abonnes = db()->query("SELECT * FROM branchements_abonnes ORDER BY type_code ASC, id ASC")->fetchAll();
    $rows    = db()->query("SELECT cle, valeur FROM branchements_page")->fetchAll();
    foreach ($rows as $r) $params[$r['cle']] = $r['valeur'];
    foreach ($types as $t) $typesCodes[$t['code']] = $t['nom'];
} catch (Throwable $e) {}

/* Item à éditer */
$editType    = null;
$editAbonne  = null;
if (isset($_GET['edit_type'])) {
    $eid = (int)$_GET['edit_type'];
    foreach ($types as $t) { if ($t['id'] === $eid) { $editType = $t; break; } }
    $onglet = 'types';
}
if (isset($_GET['edit_abonne'])) {
    $eid = (int)$_GET['edit_abonne'];
    foreach ($abonnes as $a) { if ($a['id'] === $eid) { $editAbonne = $a; break; } }
    $onglet = 'abonnes';
}
$ajouterType   = isset($_GET['ajouter_type']);
$ajouterAbonne = isset($_GET['ajouter_abonne']);

/* Totaux rapides */
$totalPrepaye  = 0;
$totalPostpaye = 0;
foreach ($abonnes as $ab) {
    if ($ab['type_code'] === 'prepaye')          $totalPrepaye  += (int)$ab['total'];
    if ($ab['type_code'] === 'postpaye_compteur') $totalPostpaye += (int)$ab['total'];
}

require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['ok'])): ?>
<div class="alert alert-success" style="margin-bottom:16px;">✅ Modifications enregistrées.</div>
<?php endif; ?>

<!-- Lien vers la page publique -->
<div style="margin-bottom:20px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
    <a href="<?= BASE_URL ?>/pages/branchement.php" target="_blank" class="btn btn-ghost btn-sm">
        🌐 Voir la page publique →
    </a>
    <span style="font-size:.82rem;color:var(--text-muted);">
        Total abonnés prépayés : <strong><?= number_format($totalPrepaye,0,',',' ') ?></strong> &nbsp;|&nbsp;
        Total postpayés : <strong><?= number_format($totalPostpaye,0,',',' ') ?></strong>
    </span>
</div>

<!-- ══════════════════════════════════════════════════════════
     ONGLETS
     ══════════════════════════════════════════════════════════ -->
<div class="brch-tabs">
    <?php foreach ($onglets as $key => $tab): ?>
    <a href="?onglet=<?= $key ?>"
       class="brch-tab <?= $onglet === $key ? 'active' : '' ?>">
        <?= $tab['icon'] ?> <?= e($tab['label']) ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- ══════════════════════════════════════════════════════════
     ONGLET 1 — TYPES DE BRANCHEMENT
     ══════════════════════════════════════════════════════════ -->
<?php if ($onglet === 'types'): ?>

<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Types de branchement</h3>
        <a href="?onglet=types&ajouter_type=1" class="btn btn-primary btn-sm">+ Ajouter un type</a>
    </div>

    <!-- Formulaire ajout / édition -->
    <?php if ($ajouterType || $editType): ?>
    <?php $ft = $editType ?? []; ?>
    <div class="admin-panel" style="border:2px solid var(--blue-300);margin-bottom:24px;">
        <h4 style="margin-top:0;"><?= $editType ? 'Modifier le type' : 'Nouveau type de branchement' ?></h4>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="type_save">
            <input type="hidden" name="id" value="<?= (int)($ft['id'] ?? 0) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label>Code interne <span style="color:red">*</span><small style="color:var(--gray-400);font-weight:400;"> (unique, ex: prepaye)</small></label>
                    <input type="text" name="code" class="form-control" required
                           pattern="[a-z0-9_]+" title="Minuscules, chiffres et _ uniquement"
                           value="<?= e($ft['code'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Nom affiché <span style="color:red">*</span></label>
                    <input type="text" name="nom" class="form-control" required
                           value="<?= e($ft['nom'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Description courte <span style="color:red">*</span></label>
                <textarea name="description" class="form-control" style="min-height:80px;" required><?= e($ft['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Comment ça fonctionne <span style="color:red">*</span></label>
                <textarea name="fonctionnement" class="form-control" style="min-height:120px;" required><?= e($ft['fonctionnement'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Avantages <small style="color:var(--gray-400);font-weight:400;">(séparés par des virgules)</small></label>
                    <textarea name="avantages" class="form-control" style="min-height:80px;"><?= e($ft['avantages'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Conditions d'accès</label>
                    <textarea name="conditions" class="form-control" style="min-height:80px;"><?= e($ft['conditions'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Icône (emoji)</label>
                    <input type="text" name="icone" class="form-control" style="max-width:100px;"
                           value="<?= e($ft['icone'] ?? '⚡') ?>">
                </div>
                <div class="form-group">
                    <label>Couleur</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="color" name="couleur" class="form-control" style="width:56px;height:38px;padding:2px;"
                               value="<?= e($ft['couleur'] ?? '#1a4e8a') ?>">
                        <input type="text" id="couleur_hex"
                               value="<?= e($ft['couleur'] ?? '#1a4e8a') ?>"
                               class="form-control" style="max-width:110px;"
                               oninput="document.querySelector('[name=couleur]').value=this.value">
                    </div>
                </div>
                <div class="form-group">
                    <label>Ordre d'affichage</label>
                    <input type="number" name="ordre" class="form-control" style="max-width:100px;" min="0"
                           value="<?= (int)($ft['ordre'] ?? 0) ?>">
                </div>
                <div class="form-group" style="justify-content:flex-end;padding-top:28px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="actif" value="1" <?= ($ft['actif'] ?? 1) ? 'checked' : '' ?>>
                        Actif (visible)
                    </label>
                </div>
            </div>

            <div class="flex gap-8" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
                <a href="?onglet=types" class="btn btn-ghost">Annuler</a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Tableau des types -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:40px;">Ord.</th>
                <th>Icône</th>
                <th>Nom</th>
                <th>Code</th>
                <th>Statut</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($types)): ?>
            <tr><td colspan="6">Aucun type de branchement. <a href="?onglet=types&ajouter_type=1">Ajouter le premier.</a></td></tr>
        <?php else: foreach ($types as $t): ?>
        <tr>
            <td style="font-family:var(--font-data);color:var(--gray-400);"><?= (int)$t['ordre'] ?></td>
            <td>
                <span style="font-size:1.4rem;display:inline-flex;align-items:center;justify-content:center;
                             width:36px;height:36px;border-radius:8px;
                             background:<?= e($t['couleur']) ?>1a;">
                    <?= e($t['icone']) ?>
                </span>
            </td>
            <td>
                <strong><?= e($t['nom']) ?></strong><br>
                <small style="color:var(--gray-400);font-size:.75rem;"><?= e(mb_strimwidth($t['description'], 0, 80, '…')) ?></small>
            </td>
            <td><code style="font-size:.75rem;background:var(--gray-100);padding:2px 7px;border-radius:4px;"><?= e($t['code']) ?></code></td>
            <td>
                <?php if ($t['actif']): ?>
                <span class="badge badge-service" style="font-size:.72rem;">Actif</span>
                <?php else: ?>
                <span class="badge" style="font-size:.72rem;background:var(--gray-100);color:var(--gray-500);">Inactif</span>
                <?php endif; ?>
            </td>
            <td>
                <div style="display:flex;gap:6px;">
                    <a href="?onglet=types&edit_type=<?= (int)$t['id'] ?>" class="btn btn-ghost btn-sm">✏️ Modifier</a>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Supprimer ce type de branchement ?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="type_supprimer">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button type="submit" class="btn btn-ghost btn-sm danger">🗑️</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- ══════════════════════════════════════════════════════════
     ONGLET 2 — STATISTIQUES ABONNÉS
     ══════════════════════════════════════════════════════════ -->
<?php elseif ($onglet === 'abonnes'): ?>

<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Statistiques abonnés</h3>
        <a href="?onglet=abonnes&ajouter_abonne=1" class="btn btn-primary btn-sm">+ Ajouter une ligne</a>
    </div>

    <!-- Formulaire ajout / édition abonné -->
    <?php if ($ajouterAbonne || $editAbonne): ?>
    <?php $fa = $editAbonne ?? []; ?>
    <div class="admin-panel" style="border:2px solid var(--blue-300);margin-bottom:24px;">
        <h4 style="margin-top:0;"><?= $editAbonne ? 'Modifier la ligne' : 'Nouvelle ligne abonnés' ?></h4>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="abonne_save">
            <input type="hidden" name="id" value="<?= (int)($fa['id'] ?? 0) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label>Type de branchement <span style="color:red">*</span></label>
                    <select name="type_code" class="form-control" required>
                        <option value="">— Choisir —</option>
                        <?php foreach ($typesCodes as $code => $nom): ?>
                        <option value="<?= e($code) ?>" <?= ($fa['type_code'] ?? '') === $code ? 'selected' : '' ?>>
                            <?= e($nom) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Mois de référence <span style="color:red">*</span></label>
                    <input type="text" name="mois_reference" class="form-control"
                           placeholder="ex : août 2026" required
                           value="<?= e($fa['mois_reference'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Localité <span style="color:red">*</span></label>
                    <input type="text" name="localite" class="form-control" required
                           placeholder="ex : Bangui"
                           value="<?= e($fa['localite'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Zone <small style="color:var(--gray-400);font-weight:400;">(optionnel)</small></label>
                    <input type="text" name="zone" class="form-control"
                           placeholder="ex : Zone I"
                           value="<?= e($fa['zone'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Compteurs</label>
                    <input type="number" name="nb_compteurs" class="form-control" min="0"
                           value="<?= (int)($fa['nb_compteurs'] ?? 0) ?>">
                </div>
                <div class="form-group">
                    <label>Branchements directs</label>
                    <input type="number" name="nb_directs" class="form-control" min="0"
                           value="<?= (int)($fa['nb_directs'] ?? 0) ?>">
                </div>
                <div class="form-group">
                    <label>Total <span style="color:red">*</span></label>
                    <input type="number" name="total" class="form-control" min="0" required
                           value="<?= (int)($fa['total'] ?? 0) ?>">
                </div>
            </div>

            <div class="flex gap-8" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
                <a href="?onglet=abonnes" class="btn btn-ghost">Annuler</a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Tableau par type -->
    <?php
    $abonnes_par_type = [];
    foreach ($abonnes as $ab) {
        $abonnes_par_type[$ab['type_code']][] = $ab;
    }
    ?>

    <?php if (empty($abonnes)): ?>
    <p style="color:var(--text-muted);">Aucune donnée d'abonnés. <a href="?onglet=abonnes&ajouter_abonne=1">Ajouter la première ligne.</a></p>
    <?php else: ?>

    <?php foreach ($abonnes_par_type as $code => $lignes):
        $nomType = $typesCodes[$code] ?? $code;
        $tot_type = array_sum(array_column($lignes, 'total'));
        $moisRef  = $lignes[0]['mois_reference'] ?? '';
    ?>
    <div style="margin-bottom:28px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;
                    margin-bottom:10px;padding-bottom:8px;border-bottom:2px solid var(--border);">
            <h4 style="margin:0;font-size:.95rem;color:var(--blue-800);"><?= e($nomType) ?></h4>
            <div style="display:flex;align-items:center;gap:12px;">
                <?php if ($moisRef): ?>
                <span style="font-size:.75rem;color:var(--text-muted);"><?= e($moisRef) ?></span>
                <?php endif; ?>
                <span class="badge badge-service" style="font-size:.72rem;">
                    Total : <?= number_format($tot_type, 0, ',', ' ') ?>
                </span>
            </div>
        </div>
        <table class="data-table" style="font-size:.85rem;">
            <thead>
                <tr>
                    <th>Localité</th>
                    <th>Zone</th>
                    <th>Compteurs</th>
                    <th>Dir.</th>
                    <th>Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lignes as $ab): ?>
            <tr>
                <td><?= e($ab['localite']) ?></td>
                <td style="color:var(--gray-400);"><?= e($ab['zone'] ?? '—') ?></td>
                <td style="font-family:var(--font-data);"><?= number_format((int)$ab['nb_compteurs'],0,',',' ') ?></td>
                <td style="font-family:var(--font-data);"><?= number_format((int)$ab['nb_directs'],  0,',',' ') ?></td>
                <td style="font-family:var(--font-data);font-weight:700;color:var(--blue-700);">
                    <?= number_format((int)$ab['total'],0,',',' ') ?>
                </td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="?onglet=abonnes&edit_abonne=<?= (int)$ab['id'] ?>" class="btn btn-ghost btn-sm">✏️</a>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Supprimer cette ligne ?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="abonne_supprimer">
                            <input type="hidden" name="id" value="<?= (int)$ab['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-sm danger">🗑️</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align:right;font-weight:600;color:var(--text-muted);">Total</td>
                    <td style="font-family:var(--font-data);font-weight:700;color:var(--blue-800);">
                        <?= number_format($tot_type,0,',',' ') ?>
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
</div>

<!-- ══════════════════════════════════════════════════════════
     ONGLET 3 — TEXTES DE LA PAGE
     ══════════════════════════════════════════════════════════ -->
<?php elseif ($onglet === 'page'): ?>

<div class="admin-panel" style="max-width:760px;">
    <h3 style="margin-top:0;">Textes de la page publique</h3>
    <p style="font-size:.88rem;color:var(--text-muted);margin-bottom:24px;">
        Ces textes s'affichent sur <a href="<?= BASE_URL ?>/pages/branchement.php" target="_blank">la page branchement</a> du site public.
    </p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="page_save">

        <div class="form-group">
            <label for="intro_titre">Titre principal</label>
            <input type="text" id="intro_titre" name="intro_titre" class="form-control"
                   value="<?= e($params['intro_titre'] ?? 'Types de branchement ENERCA') ?>">
        </div>

        <div class="form-group">
            <label for="intro_texte">Texte d'introduction</label>
            <textarea id="intro_texte" name="intro_texte" class="form-control"
                      style="min-height:120px;"><?= e($params['intro_texte'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="contact_texte">Texte du bloc contact / démarche</label>
            <textarea id="contact_texte" name="contact_texte" class="form-control"
                      style="min-height:100px;"><?= e($params['contact_texte'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="mois_reference">Mois de référence des statistiques</label>
            <input type="text" id="mois_reference" name="mois_reference" class="form-control"
                   style="max-width:260px;"
                   placeholder="ex : août 2026"
                   value="<?= e($params['mois_reference'] ?? '') ?>">
            <small style="color:var(--gray-400);">Apparaît dans la barre de statistiques et les tableaux abonnés.</small>
        </div>

        <button type="submit" class="btn btn-primary">💾 Enregistrer les textes</button>
    </form>
</div>

<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     STYLES ONGLETS
     ══════════════════════════════════════════════════════════ -->
<style>
.brch-tabs {
    display: flex;
    gap: 4px;
    margin-bottom: 24px;
    border-bottom: 2px solid var(--border);
    padding-bottom: 0;
}
.brch-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 20px;
    font-size: .88rem;
    font-weight: 600;
    color: var(--text-muted);
    text-decoration: none;
    border-radius: var(--radius-md) var(--radius-md) 0 0;
    border: 1px solid transparent;
    border-bottom: none;
    transition: background .15s, color .15s;
    position: relative;
    bottom: -2px;
}
.brch-tab:hover { background: var(--gray-50); color: var(--blue-700); }
.brch-tab.active {
    background: var(--white);
    color: var(--blue-800);
    border-color: var(--border);
    border-bottom-color: var(--white);
}
.btn.danger { color: var(--red-600, #dc2626); }
.btn.danger:hover { background: var(--red-50, #fef2f2); }
</style>

<script>
/* Synchronise le picker couleur avec le champ texte */
document.addEventListener('DOMContentLoaded', function () {
    var picker = document.querySelector('[name="couleur"]');
    var hex    = document.getElementById('couleur_hex');
    if (picker && hex) {
        picker.addEventListener('input', function () { hex.value = this.value; });
    }
});
</script>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
