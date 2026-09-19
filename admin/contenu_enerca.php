<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'contenu_enerca';

/* ------------------------------------------------------------------ */
/* Blocs éditables de la page L'ENERCA                                  */
/* ------------------------------------------------------------------ */
$blocs = [
    'presentation_titre'    => ['label' => 'Présentation — Titre',           'type' => 'text',     'section' => 'presentation'],
    'presentation_texte1'   => ['label' => 'Présentation — Paragraphe 1',    'type' => 'textarea', 'section' => 'presentation'],
    'presentation_texte2'   => ['label' => 'Présentation — Paragraphe 2',    'type' => 'textarea', 'section' => 'presentation'],
    'presentation_creation' => ['label' => 'Repères — Date de création',     'type' => 'text',     'section' => 'presentation'],
    'presentation_zone'     => ['label' => "Repères — Zone d'intervention",  'type' => 'text',     'section' => 'presentation'],

    'direction_texte'       => ['label' => 'Gouvernance — Texte',            'type' => 'textarea', 'section' => 'direction'],
    'dg_nom'                => ['label' => 'Directeur général — Nom',        'type' => 'text',     'section' => 'direction'],
    'dg_titre'              => ['label' => 'Directeur général — Titre/Poste','type' => 'text',     'section' => 'direction'],
    'dg_biographie'         => ['label' => 'Directeur général — Biographie', 'type' => 'textarea', 'section' => 'direction'],

    'vision_texte'          => ['label' => 'Vision — Texte principal',       'type' => 'textarea', 'section' => 'vision'],
    'vision_citation'       => ['label' => 'Vision — Citation',              'type' => 'textarea', 'section' => 'vision'],

    'valeur_1_titre'        => ['label' => 'Valeur 1 — Titre',               'type' => 'text',     'section' => 'valeurs'],
    'valeur_1_texte'        => ['label' => 'Valeur 1 — Texte',               'type' => 'textarea', 'section' => 'valeurs'],
    'valeur_2_titre'        => ['label' => 'Valeur 2 — Titre',               'type' => 'text',     'section' => 'valeurs'],
    'valeur_2_texte'        => ['label' => 'Valeur 2 — Texte',               'type' => 'textarea', 'section' => 'valeurs'],
    'valeur_3_titre'        => ['label' => 'Valeur 3 — Titre',               'type' => 'text',     'section' => 'valeurs'],
    'valeur_3_texte'        => ['label' => 'Valeur 3 — Texte',               'type' => 'textarea', 'section' => 'valeurs'],
    'valeur_4_titre'        => ['label' => 'Valeur 4 — Titre',               'type' => 'text',     'section' => 'valeurs'],
    'valeur_4_texte'        => ['label' => 'Valeur 4 — Texte',               'type' => 'textarea', 'section' => 'valeurs'],

    'chiffre_1_valeur'      => ['label' => 'Chiffre clé 1 — Valeur (ex: 15)','type' => 'text',    'section' => 'chiffres'],
    'chiffre_1_unite'       => ['label' => 'Chiffre clé 1 — Unité (ex: MWc)','type' => 'text',    'section' => 'chiffres'],
    'chiffre_1_label'       => ['label' => 'Chiffre clé 1 — Libellé',        'type' => 'text',    'section' => 'chiffres'],
    'chiffre_2_valeur'      => ['label' => 'Chiffre clé 2 — Valeur',         'type' => 'text',    'section' => 'chiffres'],
    'chiffre_2_unite'       => ['label' => 'Chiffre clé 2 — Unité',          'type' => 'text',    'section' => 'chiffres'],
    'chiffre_2_label'       => ['label' => 'Chiffre clé 2 — Libellé',        'type' => 'text',    'section' => 'chiffres'],
    'chiffre_3_valeur'      => ['label' => 'Chiffre clé 3 — Valeur',         'type' => 'text',    'section' => 'chiffres'],
    'chiffre_3_unite'       => ['label' => 'Chiffre clé 3 — Unité',          'type' => 'text',    'section' => 'chiffres'],
    'chiffre_3_label'       => ['label' => 'Chiffre clé 3 — Libellé',        'type' => 'text',    'section' => 'chiffres'],
    'chiffre_4_valeur'      => ['label' => 'Chiffre clé 4 — Valeur',         'type' => 'text',    'section' => 'chiffres'],
    'chiffre_4_unite'       => ['label' => 'Chiffre clé 4 — Unité',          'type' => 'text',    'section' => 'chiffres'],
    'chiffre_4_label'       => ['label' => 'Chiffre clé 4 — Libellé',        'type' => 'text',    'section' => 'chiffres'],
    'chiffres_note'         => ['label' => 'Chiffres clés — Note de bas de page', 'type' => 'text','section' => 'chiffres'],
];

$sections = [
    'presentation' => ['label' => '🏛️ Présentation',    'icon' => '🏛️'],
    'direction'    => ['label' => '👔 Gouvernance',       'icon' => '👔'],
    'vision'       => ['label' => '🎯 Vision',            'icon' => '🎯'],
    'valeurs'      => ['label' => '⭐ Valeurs',           'icon' => '⭐'],
    'chiffres'     => ['label' => '📊 Chiffres clés',     'icon' => '📊'],
];

$succes = false;
$erreur = null;

/* ------------------------------------------------------------------ */
/* Créer la table si elle n'existe pas encore                           */
/* ------------------------------------------------------------------ */
try {
    db()->exec("CREATE TABLE IF NOT EXISTS contenu_site (
        cle     VARCHAR(100) PRIMARY KEY,
        valeur  TEXT NOT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {}

/* ------------------------------------------------------------------ */
/* SAUVEGARDE                                                            */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'sauvegarder') {
    csrf_verify();
    try {
        $stmt = db()->prepare("INSERT INTO contenu_site (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), updated_at = NOW()");
        foreach ($blocs as $cle => $meta) {
            $valeur = trim($_POST[$cle] ?? '');
            $stmt->execute([$cle, $valeur]);
        }
        journaliser('contenu_enerca_modifie', $adminCourant['id']);
        $succes = true;
    } catch (Throwable $e) {
        $erreur = "Enregistrement impossible : " . $e->getMessage();
    }
}

/* ------------------------------------------------------------------ */
/* Chargement des valeurs actuelles                                      */
/* ------------------------------------------------------------------ */
$valeurs = [];
// Valeurs par défaut
$defaults = [
    'presentation_titre'    => "Une entreprise au service de l'énergie nationale",
    'presentation_texte1'   => "L'ENERCA — Énergie Centrafricaine — est l'opérateur historique du secteur électrique en République centrafricaine. Créée le 25 octobre 1967, elle intervient sur l'ensemble de la chaîne de valeur de l'électricité : production, transport, distribution et commercialisation.",
    'presentation_texte2'   => "Elle exploite notamment le complexe hydroélectrique de Boali, les centrales solaires de Sakaï et Danzi, ainsi que la centrale thermique de Bangui, et poursuit la modernisation de son réseau.",
    'presentation_creation' => '25 octobre 1967',
    'presentation_zone'     => 'République centrafricaine',
    'direction_texte'       => "Les informations relatives à la direction générale de l'ENERCA (composition, mandat) seront publiées ici après validation officielle par l'entreprise.",
    'dg_nom'                => '',
    'dg_titre'              => 'Directeur Général',
    'dg_biographie'         => '',
    'vision_texte'          => "L'ENERCA œuvre à l'extension et à la modernisation de son réseau pour améliorer l'accès à l'électricité, diversifier ses sources de production — hydroélectricité, solaire, thermique — et renforcer la fiabilité de la fourniture sur l'ensemble du territoire centrafricain.",
    'vision_citation'       => '« Une énergie fiable, accessible et durable pour accompagner le développement du pays. »',
    'valeur_1_titre' => 'Service public', 'valeur_1_texte' => "Une mission d'intérêt général au service de la population.",
    'valeur_2_titre' => 'Fiabilité',      'valeur_2_texte' => "La continuité et la qualité de la fourniture d'électricité.",
    'valeur_3_titre' => 'Transparence',   'valeur_3_texte' => "Une information claire vis-à-vis des clients et partenaires.",
    'valeur_4_titre' => 'Modernisation',  'valeur_4_texte' => "La digitalisation et l'amélioration continue du réseau.",
    'chiffre_1_valeur' => '15', 'chiffre_1_unite' => 'MWc', 'chiffre_1_label' => 'Sakaï 1',
    'chiffre_2_valeur' => '25', 'chiffre_2_unite' => 'MWc', 'chiffre_2_label' => 'Danzi',
    'chiffre_3_valeur' => '10', 'chiffre_3_unite' => 'MW',  'chiffre_3_label' => 'Centrale thermique de Bangui',
    'chiffre_4_valeur' => '60', 'chiffre_4_unite' => 'MW',  'chiffre_4_label' => 'Objectif Sakaï 2',
    'chiffres_note'    => "Données à valider auprès de l'ENERCA avant publication officielle.",
];

try {
    $rows = db()->query("SELECT cle, valeur FROM contenu_site")->fetchAll();
    foreach ($rows as $r) $valeurs[$r['cle']] = $r['valeur'];
} catch (Throwable $e) {}

// Fusion defaults + BDD
foreach ($defaults as $k => $v) {
    if (!isset($valeurs[$k])) $valeurs[$k] = $v;
}

// Après POST : afficher les valeurs saisies
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($blocs as $cle => $meta) {
        $valeurs[$cle] = trim($_POST[$cle] ?? $valeurs[$cle]);
    }
}

$sectionActive = $_GET['section'] ?? array_key_first($sections);
if (!isset($sections[$sectionActive])) $sectionActive = array_key_first($sections);

$pageTitle = "Contenu de la page L'ENERCA";
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if ($succes): ?>
    <div class="alert alert-success">✅ Contenu enregistré avec succès. <a href="<?= BASE_URL ?>/pages/enerca.php" target="_blank">Voir la page →</a></div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error">❌ <?= e($erreur) ?></div>
<?php endif; ?>

<div style="display:flex;gap:24px;align-items:flex-start;">

    <!-- Onglets latéraux -->
    <nav style="min-width:190px;display:flex;flex-direction:column;gap:4px;">
        <?php foreach ($sections as $sk => $sl): ?>
            <a href="?section=<?= $sk ?>"
               style="padding:9px 14px;border-radius:var(--radius-sm);font-size:.88rem;font-weight:<?= $sectionActive===$sk?'600':'400' ?>;
                      background:<?= $sectionActive===$sk?'var(--blue-700)':'var(--white)' ?>;
                      color:<?= $sectionActive===$sk?'#fff':'var(--text-main)' ?>;
                      border:1px solid <?= $sectionActive===$sk?'var(--blue-700)':'var(--border)' ?>;
                      text-decoration:none;display:flex;align-items:center;gap:8px;">
                <?= $sl['label'] ?>
            </a>
        <?php endforeach; ?>
        <hr style="margin:8px 0;border:none;border-top:1px solid var(--border);">
        <a href="<?= BASE_URL ?>/pages/enerca.php" target="_blank"
           style="padding:9px 14px;border-radius:var(--radius-sm);font-size:.82rem;color:var(--blue-600);border:1px solid var(--border);background:var(--white);text-decoration:none;">
            🌐 Voir la page
        </a>
    </nav>

    <!-- Formulaire -->
    <div class="admin-panel" style="flex:1;">
        <div class="admin-panel-head">
            <h3 style="margin:0;"><?= $sections[$sectionActive]['label'] ?></h3>
            <span style="font-size:.8rem;color:var(--text-muted);">Section <code><?= e($sectionActive) ?></code></span>
        </div>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="sauvegarder">

            <!-- Champs cachés pour les autres sections (pour tout sauvegarder d'un coup) -->
            <?php foreach ($blocs as $cle => $meta):
                if ($meta['section'] !== $sectionActive): ?>
                    <input type="hidden" name="<?= e($cle) ?>" value="<?= e($valeurs[$cle] ?? '') ?>">
            <?php endif; endforeach; ?>

            <!-- Champs visibles de la section active -->
            <?php foreach ($blocs as $cle => $meta):
                if ($meta['section'] !== $sectionActive) continue;
            ?>
                <div class="form-group">
                    <label><?= e($meta['label']) ?></label>
                    <?php if ($meta['type'] === 'textarea'): ?>
                        <textarea name="<?= e($cle) ?>" class="form-control" rows="4"><?= e($valeurs[$cle] ?? '') ?></textarea>
                    <?php else: ?>
                        <input type="text" name="<?= e($cle) ?>" class="form-control"
                               value="<?= e($valeurs[$cle] ?? '') ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="flex gap-8" style="margin-top:8px;">
                <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
                <a href="<?= BASE_URL ?>/pages/enerca.php" target="_blank" class="btn btn-ghost">Aperçu</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
