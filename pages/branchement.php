<?php
/**
 * ENERCA — Types de branchement
 * Page publique présentant les différents modes de raccordement
 * et les statistiques d'abonnés tirées de la base de données.
 */
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle       = "Types de branchement — ENERCA";
$pageDescription = "Découvrez les différents types de branchement proposés par l'ENERCA : prépayé, postpayé, moyenne tension, basse tension. Statistiques d'abonnés en République centrafricaine.";

/* ================================================================
   Chargement des données depuis la base
   ================================================================ */
$types    = [];
$abonnes  = [];
$params_page = [];

try {
    $pdo = db();

    /* Types de branchement (actifs, triés) */
    $types = $pdo->query(
        "SELECT * FROM branchements_types WHERE actif = 1 ORDER BY ordre ASC"
    )->fetchAll();

    /* Statistiques abonnés */
    $abonnes = $pdo->query(
        "SELECT * FROM branchements_abonnes ORDER BY type_code ASC, id ASC"
    )->fetchAll();

    /* Paramètres de la page */
    $rows = $pdo->query("SELECT cle, valeur FROM branchements_page")->fetchAll();
    foreach ($rows as $r) {
        $params_page[$r['cle']] = $r['valeur'];
    }
} catch (Throwable $e) {
    /* En cas d'erreur BD on affiche des valeurs par défaut */
}

/* Regrouper les abonnés par type_code */
$abonnes_par_type = [];
foreach ($abonnes as $ab) {
    $abonnes_par_type[$ab['type_code']][] = $ab;
}

/* Totaux prépayés */
$total_prepaye = 0;
foreach ($abonnes_par_type['prepaye'] ?? [] as $ab) {
    $total_prepaye += (int)$ab['total'];
}

/* Totaux postpayés */
$total_postpaye_cpt = 0;
$total_postpaye_dir = 0;
foreach ($abonnes_par_type['postpaye_compteur'] ?? [] as $ab) {
    $total_postpaye_cpt += (int)$ab['nb_compteurs'];
    $total_postpaye_dir += (int)$ab['nb_directs'];
}
$total_postpaye = $total_postpaye_cpt + $total_postpaye_dir;

$mois_ref    = $params_page['mois_reference'] ?? '';
$intro_titre = $params_page['intro_titre']    ?? 'Types de branchement ENERCA';
$intro_texte = $params_page['intro_texte']    ?? '';
$contact_txt = $params_page['contact_texte']  ?? '';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ══════════════════════════════════════════════════════════
     HERO
     ══════════════════════════════════════════════════════════ -->
<section class="hero" style="padding-bottom:60px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div>
            <div class="hero-eyebrow"><span class="dot"></span> Raccordement au réseau</div>
            <h1 style="font-size:var(--step-3);"><?= e($intro_titre) ?></h1>
            <p class="hero-lead" style="max-width:680px;">
                <?= e($intro_texte) ?>
            </p>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     CHIFFRES CLÉS ABONNÉS
     ══════════════════════════════════════════════════════════ -->
<section class="section" style="padding-top:0;padding-bottom:0;">
    <div class="container">
        <div class="brch-stats-bar">
            <div class="brch-stat-item">
                <span class="brch-stat-value"><?= number_format($total_prepaye, 0, ',', ' ') ?></span>
                <span class="brch-stat-label">Abonnés prépayés</span>
            </div>
            <div class="brch-stat-sep"></div>
            <div class="brch-stat-item">
                <span class="brch-stat-value"><?= number_format($total_postpaye, 0, ',', ' ') ?></span>
                <span class="brch-stat-label">Abonnés postpayés</span>
            </div>
            <div class="brch-stat-sep"></div>
            <div class="brch-stat-item">
                <span class="brch-stat-value"><?= number_format($total_prepaye + $total_postpaye, 0, ',', ' ') ?></span>
                <span class="brch-stat-label">Total abonnés</span>
            </div>
            <?php if ($mois_ref): ?>
            <div class="brch-stat-sep"></div>
            <div class="brch-stat-item">
                <span class="brch-stat-value" style="font-size:1rem;font-weight:500;color:var(--text-muted);"><?= e($mois_ref) ?></span>
                <span class="brch-stat-label">Mois de référence</span>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     TYPES DE BRANCHEMENT
     ══════════════════════════════════════════════════════════ -->
<section class="section">
    <div class="container">

        <div class="section-header" style="margin-bottom:40px;">
            <h2>Les types de branchement</h2>
            <p class="section-lead">Chaque mode de raccordement répond à des besoins spécifiques. Consultez les détails ci-dessous pour choisir la formule adaptée à votre situation.</p>
        </div>

        <?php if (empty($types)): ?>
        <div class="alert alert-info">Les informations sur les types de branchement sont en cours de mise à jour. Contactez-nous directement.</div>
        <?php else: ?>

        <div class="brch-types-list">
        <?php foreach ($types as $i => $type):
            $abs_type = $abonnes_par_type[$type['code']] ?? [];
            $total_type = array_sum(array_column($abs_type, 'total'));

            /* Avantages en liste */
            $avantages = array_filter(array_map('trim', explode(',', $type['avantages'] ?? '')));
        ?>
        <article class="brch-type-card" id="type-<?= e($type['code']) ?>">

            <!-- En-tête de la carte -->
            <div class="brch-type-header" style="border-left-color:<?= e($type['couleur']) ?>;">
                <div class="brch-type-icon" style="background:<?= e($type['couleur']) ?>1a;color:<?= e($type['couleur']) ?>;">
                    <?= e($type['icone']) ?>
                </div>
                <div class="brch-type-title-block">
                    <h3 class="brch-type-title"><?= e($type['nom']) ?></h3>
                    <?php if ($total_type > 0): ?>
                    <span class="brch-type-badge" style="background:<?= e($type['couleur']) ?>1a;color:<?= e($type['couleur']) ?>;border-color:<?= e($type['couleur']) ?>40;">
                        <?= number_format($total_type, 0, ',', ' ') ?> abonné<?= $total_type > 1 ? 's' : '' ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Corps -->
            <div class="brch-type-body">

                <!-- Description courte -->
                <p class="brch-type-desc"><?= e($type['description']) ?></p>

                <!-- Comment ça marche -->
                <div class="brch-detail-block">
                    <h4 class="brch-detail-title">
                        <span class="brch-detail-icon">⚙️</span> Comment ça fonctionne
                    </h4>
                    <p><?= nl2br(e($type['fonctionnement'])) ?></p>
                </div>

                <!-- Avantages -->
                <?php if (!empty($avantages)): ?>
                <div class="brch-detail-block">
                    <h4 class="brch-detail-title">
                        <span class="brch-detail-icon">✅</span> Avantages
                    </h4>
                    <ul class="brch-avantages-list">
                        <?php foreach ($avantages as $av): ?>
                        <li><?= e($av) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php elseif ($type['avantages']): ?>
                <div class="brch-detail-block">
                    <h4 class="brch-detail-title"><span class="brch-detail-icon">✅</span> Avantages</h4>
                    <p><?= nl2br(e($type['avantages'])) ?></p>
                </div>
                <?php endif; ?>

                <!-- Conditions -->
                <?php if ($type['conditions']): ?>
                <div class="brch-detail-block">
                    <h4 class="brch-detail-title">
                        <span class="brch-detail-icon">📋</span> Conditions d'accès
                    </h4>
                    <p><?= nl2br(e($type['conditions'])) ?></p>
                </div>
                <?php endif; ?>

                <!-- Tableau abonnés si données disponibles -->
                <?php if (!empty($abs_type)): ?>
                <div class="brch-detail-block brch-abonnes-block">
                    <h4 class="brch-detail-title">
                        <span class="brch-detail-icon">👥</span> Abonnés
                        <?php if ($mois_ref): ?>
                        <span class="brch-mois-badge"><?= e($mois_ref) ?></span>
                        <?php endif; ?>
                    </h4>
                    <div class="brch-table-wrap">
                    <table class="brch-table">
                        <thead>
                            <tr>
                                <th>Localité</th>
                                <?php if ($type['code'] === 'postpaye_compteur'): ?>
                                <th>Zone</th>
                                <th>Compteurs</th>
                                <th>Branchements directs</th>
                                <?php elseif (in_array($type['code'], ['mt','bt_tc'])): ?>
                                <?php else: ?>
                                <th>Zone</th>
                                <?php endif; ?>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($abs_type as $ab): ?>
                            <tr>
                                <td><?= e($ab['localite']) ?></td>
                                <?php if ($type['code'] === 'postpaye_compteur'): ?>
                                <td><?= e($ab['zone'] ?? '—') ?></td>
                                <td><?= number_format((int)$ab['nb_compteurs'], 0, ',', ' ') ?></td>
                                <td><?= number_format((int)$ab['nb_directs'],   0, ',', ' ') ?></td>
                                <?php elseif (in_array($type['code'], ['mt','bt_tc'])): ?>
                                <?php else: ?>
                                <td><?= e($ab['zone'] ?? '—') ?></td>
                                <?php endif; ?>
                                <td><strong><?= number_format((int)$ab['total'], 0, ',', ' ') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="<?php
                                    if ($type['code'] === 'postpaye_compteur') echo 3;
                                    elseif (in_array($type['code'], ['mt','bt_tc'])) echo 1;
                                    else echo 2;
                                ?>" style="text-align:right;font-weight:600;color:var(--text-muted);">
                                    Total
                                </td>
                                <?php if ($type['code'] === 'postpaye_compteur'): ?>
                                <td><strong><?= number_format(array_sum(array_column($abs_type,'nb_directs')), 0, ',', ' ') ?></strong></td>
                                <?php endif; ?>
                                <td><strong style="color:<?= e($type['couleur']) ?>;"><?= number_format($total_type, 0, ',', ' ') ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>
                <?php endif; ?>

            </div><!-- /brch-type-body -->
        </article>
        <?php endforeach; ?>
        </div><!-- /brch-types-list -->

        <?php endif; ?>

    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     CTA — Contact / Agence
     ══════════════════════════════════════════════════════════ -->
<section class="section" style="background:var(--gray-50);padding-top:48px;padding-bottom:48px;">
    <div class="container" style="max-width:860px;">
        <div class="brch-cta-grid">
            <div class="brch-cta-text">
                <h3>Comment faire une demande de raccordement ?</h3>
                <p><?= e($contact_txt) ?></p>
            </div>
            <div class="brch-cta-actions">
                <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-primary">
                    📍 Nos agences &amp; contacts
                </a>
                <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-ghost">
                    ✉️ Nous écrire
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     STYLES SPÉCIFIQUES
     ══════════════════════════════════════════════════════════ -->
<style>
/* ---- Barre de stats ---- */
.brch-stats-bar {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 0;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 24px 32px;
    margin: -32px 0 0;
    box-shadow: var(--shadow-md);
    position: relative;
    z-index: 10;
}
.brch-stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 8px 36px;
    gap: 4px;
}
.brch-stat-value {
    font-family: var(--font-data);
    font-size: 2rem;
    font-weight: 700;
    color: var(--blue-800);
    line-height: 1;
}
.brch-stat-label {
    font-size: .78rem;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .06em;
    white-space: nowrap;
}
.brch-stat-sep {
    width: 1px;
    height: 40px;
    background: var(--border);
    flex-shrink: 0;
}

/* ---- Liste des types ---- */
.brch-types-list {
    display: flex;
    flex-direction: column;
    gap: 32px;
}
.brch-type-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: box-shadow .2s;
}
.brch-type-card:hover {
    box-shadow: var(--shadow-md);
}
.brch-type-header {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 24px 28px;
    border-bottom: 1px solid var(--border);
    border-left: 5px solid transparent;
    background: var(--gray-50);
}
.brch-type-icon {
    width: 52px;
    height: 52px;
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    flex-shrink: 0;
}
.brch-type-title-block {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.brch-type-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--blue-900);
    margin: 0;
    line-height: 1.3;
}
.brch-type-badge {
    display: inline-block;
    font-size: .75rem;
    font-weight: 600;
    padding: 2px 10px;
    border-radius: 999px;
    border: 1px solid transparent;
    width: fit-content;
}

/* ---- Corps ---- */
.brch-type-body {
    padding: 24px 28px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.brch-type-desc {
    font-size: 1rem;
    color: var(--gray-700);
    line-height: 1.7;
    margin: 0;
    padding-bottom: 4px;
    border-bottom: 1px solid var(--border);
}
.brch-detail-block {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.brch-detail-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: var(--text-muted);
    margin: 0;
}
.brch-detail-title .brch-detail-icon { font-size: 1rem; }
.brch-detail-block p {
    margin: 0;
    font-size: .93rem;
    color: var(--gray-700);
    line-height: 1.65;
}
.brch-avantages-list {
    margin: 0;
    padding-left: 18px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.brch-avantages-list li {
    font-size: .93rem;
    color: var(--gray-700);
    line-height: 1.55;
}

/* ---- Tableau abonnés ---- */
.brch-abonnes-block {
    background: var(--gray-50);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 16px 18px;
}
.brch-mois-badge {
    font-size: .7rem;
    font-weight: 500;
    background: var(--gray-200);
    color: var(--gray-600);
    padding: 2px 8px;
    border-radius: 999px;
    margin-left: 6px;
    text-transform: none;
    letter-spacing: 0;
}
.brch-table-wrap { overflow-x: auto; }
.brch-table {
    width: 100%;
    border-collapse: collapse;
    font-size: .85rem;
    margin-top: 8px;
}
.brch-table th {
    text-align: left;
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--text-muted);
    padding: 7px 12px;
    border-bottom: 2px solid var(--border);
    white-space: nowrap;
}
.brch-table td {
    padding: 8px 12px;
    border-bottom: 1px solid var(--border);
    color: var(--gray-700);
}
.brch-table tbody tr:last-child td { border-bottom: none; }
.brch-table tfoot td {
    padding: 10px 12px;
    border-top: 2px solid var(--border);
    font-size: .85rem;
    background: var(--white);
}

/* ---- CTA ---- */
.brch-cta-grid {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 32px;
    align-items: center;
}
.brch-cta-text h3 { margin: 0 0 8px; font-size: 1.15rem; }
.brch-cta-text p  { margin: 0; font-size: .92rem; color: var(--gray-600); line-height: 1.6; }
.brch-cta-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    flex-shrink: 0;
}

/* ---- Responsive ---- */
@media (max-width: 640px) {
    .brch-stats-bar   { flex-direction: column; padding: 20px; }
    .brch-stat-sep    { width: 60%; height: 1px; }
    .brch-stat-item   { padding: 10px 0; }
    .brch-type-header { flex-direction: column; align-items: flex-start; }
    .brch-type-body   { padding: 18px; }
    .brch-cta-grid    { grid-template-columns: 1fr; }
    .brch-cta-actions { flex-direction: row; flex-wrap: wrap; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
