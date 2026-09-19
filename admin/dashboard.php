<?php
/**
 * ENERCA — Tableau de bord d'administration
 * Dashboard principal : KPIs, activité récente, messages non lus, accès rapides.
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';

$pageTitle  = "Tableau de bord";
$activeMenu = 'dashboard';

/* ── Helper : compter une table ────────────────────────────────── */
function compterLignes(string $table): int {
    try { return (int) db()->query("SELECT COUNT(*) FROM `$table`")->fetchColumn(); }
    catch (Throwable $e) { return 0; }
}

/* ── KPIs principaux ───────────────────────────────────────────── */
$kpis = [
    ['label' => 'Infrastructures', 'value' => compterLignes('infrastructures'), 'icon' => '🏗️', 'color' => '#1d4ed8', 'bg' => '#eff6ff', 'href' => '/admin/infrastructures.php'],
    ['label' => 'Projets',         'value' => compterLignes('projets'),          'icon' => '📁', 'color' => '#0f766e', 'bg' => '#f0fdfa', 'href' => '/admin/projets.php'],
    ['label' => 'Actualités',      'value' => compterLignes('actualites'),       'icon' => '📰', 'color' => '#b45309', 'bg' => '#fffbeb', 'href' => '/admin/actualites.php'],
    ['label' => 'Documents',       'value' => compterLignes('documents'),        'icon' => '📄', 'color' => '#7c3aed', 'bg' => '#f5f3ff', 'href' => '/admin/documents.php'],
    ['label' => 'Médias',          'value' => compterLignes('medias'),           'icon' => '🎞️', 'color' => '#be185d', 'bg' => '#fdf2f8', 'href' => '/admin/medias.php'],
    ['label' => 'Partenaires',     'value' => compterLignes('partenaires'),      'icon' => '🤝', 'color' => '#166534', 'bg' => '#f0fdf4', 'href' => '/admin/partenaires.php'],
];

/* ── Messages de contact ───────────────────────────────────────── */
$msgNonTraites = 0;
$msgTotal      = 0;
$derniersMsg   = [];
try {
    $msgTotal      = (int) db()->query("SELECT COUNT(*) FROM messages_contact")->fetchColumn();
    $msgNonTraites = (int) db()->query("SELECT COUNT(*) FROM messages_contact WHERE traite = 0")->fetchColumn();

    /* Colonnes variables selon les migrations appliquées */
    $colonnes = db()->query("SHOW COLUMNS FROM messages_contact")->fetchAll(PDO::FETCH_COLUMN);
    $hasPhoto  = in_array('photo', $colonnes);
    $hasTel    = in_array('telephone', $colonnes);

    $sel = "SELECT id, nom, email, categorie, sujet, message, traite, created_at"
         . ($hasTel ? ', telephone' : '')
         . ($hasPhoto ? ', photo' : ', NULL AS photo');

    $stmtMsg = db()->query("$sel FROM messages_contact ORDER BY created_at DESC LIMIT 5");
    $derniersMsg = $stmtMsg->fetchAll();
} catch (Throwable $e) { $derniersMsg = []; }

/* ── Dernières actualités ──────────────────────────────────────── */
$dernieresActu = [];
try {
    $dernieresActu = db()->query(
        "SELECT id, titre, created_at FROM actualites ORDER BY created_at DESC LIMIT 4"
    )->fetchAll();
} catch (Throwable $e) {}

/* ── Activité récente (historique) ────────────────────────────── */
$activiteRecente = [];
if (($adminCourant['role'] ?? '') === 'super_admin') {
    try {
        $activiteRecente = db()->query(
            "SELECT h.action, h.created_at, u.nom AS user_nom, u.role AS user_role
             FROM historique_actions h
             LEFT JOIN users u ON u.id = h.user_id
             ORDER BY h.created_at DESC LIMIT 8"
        )->fetchAll();
    } catch (Throwable $e) {}
}

/* ── Labels actions courts ─────────────────────────────────────── */
function labelCourt(string $action): string {
    $map = [
        'actualite_ajoutee'          => 'Actualité ajoutée',
        'actualite_modifiee'         => 'Actualité modifiée',
        'actualite_supprimee'        => 'Actualité supprimée',
        'document_ajoute'            => 'Document ajouté',
        'document_supprime'          => 'Document supprimé',
        'media_ajoute'               => 'Média ajouté',
        'media_supprime'             => 'Média supprimé',
        'infrastructure_enregistree' => 'Infrastructure maj',
        'infrastructure_supprimee'   => 'Infrastructure supprimée',
        'projet_enregistre'          => 'Projet enregistré',
        'projet_supprime'            => 'Projet supprimé',
        'message_contact_traite'     => 'Message traité',
        'message_contact_supprime'   => 'Message supprimé',
        'admin_connexion'            => 'Connexion',
        'admin_deconnexion'          => 'Déconnexion',
        'historique_purge_auto'      => 'Purge auto historique',
        'historique_purge'           => 'Purge historique',
    ];
    foreach ($map as $k => $v) {
        if (str_starts_with($action, $k)) return $v;
    }
    return ucfirst(str_replace('_', ' ', $action));
}

/* ── Couleur action ────────────────────────────────────────────── */
function actionColor(string $action): string {
    if (str_contains($action, 'suppri')) return '#dc2626';
    if (str_contains($action, 'ajoute') || str_contains($action, 'cree') || str_contains($action, 'enregistre')) return '#16a34a';
    if (str_contains($action, 'modifie') || str_contains($action, 'traite')) return '#d97706';
    if (str_contains($action, 'connexion')) return '#2563eb';
    return '#6b7280';
}

/* ── Labels catégorie message ──────────────────────────────────── */
function labelCategorie(string $cat): string {
    return match($cat) {
        'question_generale' => 'Question',
        'panne'             => 'Panne',
        'branchement'       => 'Branchement',
        'facturation'       => 'Facturation',
        'reclamation'       => 'Réclamation',
        'partenariat'       => 'Partenariat',
        default             => ucfirst($cat),
    };
}

require_once __DIR__ . '/inc_layout_top.php';
?>

<style>
/* ================================================================
   DASHBOARD — styles spécifiques
   ================================================================ */

/* ---- Bannière de bienvenue ------------------------------------ */
.dash-welcome {
    background: linear-gradient(135deg, var(--blue-900) 0%, #0f3460 60%, #1a1a5e 100%);
    border-radius: var(--radius-lg);
    padding: clamp(20px, 3vw, 32px) clamp(24px, 4vw, 40px);
    margin-bottom: 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    position: relative;
    overflow: hidden;
}
.dash-welcome::before {
    content: '';
    position: absolute;
    top: -40px; right: -40px;
    width: 200px; height: 200px;
    background: rgba(255,255,255,.04);
    border-radius: 50%;
}
.dash-welcome::after {
    content: '';
    position: absolute;
    bottom: -60px; left: 30%;
    width: 300px; height: 300px;
    background: rgba(255,255,255,.03);
    border-radius: 50%;
}
.dash-welcome-text { position: relative; z-index: 1; }
.dash-welcome-text h2 {
    color: #fff;
    font-size: clamp(1.1rem, 2.5vw, 1.45rem);
    margin: 0 0 4px;
}
.dash-welcome-text p {
    color: #9db3c9;
    font-size: .88rem;
    margin: 0;
}
.dash-welcome-date {
    position: relative; z-index: 1;
    text-align: right;
    color: #7c93ab;
    font-family: var(--font-data);
    font-size: .78rem;
    line-height: 1.6;
}
.dash-welcome-date strong {
    display: block;
    color: var(--gold-400);
    font-size: 1rem;
    font-weight: 700;
}

/* ---- Grille KPIs --------------------------------------------- */
.dash-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
    gap: 16px;
    margin-bottom: 28px;
}
.dash-kpi {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 20px 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    text-decoration: none;
    transition: transform .2s ease, box-shadow .2s ease;
    position: relative;
    overflow: hidden;
}
.dash-kpi::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: var(--kpi-color, var(--blue-600));
}
.dash-kpi:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 28px rgba(6,28,51,.12);
}
.dash-kpi-icon {
    width: 42px; height: 42px;
    border-radius: var(--radius-sm);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem;
    background: var(--kpi-bg, #eff6ff);
}
.dash-kpi-value {
    font-family: var(--font-data);
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-main);
    line-height: 1;
}
.dash-kpi-label {
    font-size: .8rem;
    color: var(--text-muted);
    font-weight: 500;
}

/* ---- Grille principale 2 colonnes ----------------------------- */
.dash-grid {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 20px;
    margin-bottom: 20px;
}
@media (max-width: 1100px) { .dash-grid { grid-template-columns: 1fr; } }

/* ---- Panels --------------------------------------------------- */
.dash-panel {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    overflow: hidden;
}
.dash-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border);
    background: var(--gray-50);
}
.dash-panel-head h3 {
    margin: 0;
    font-size: .95rem;
    color: var(--text-main);
    display: flex;
    align-items: center;
    gap: 8px;
}
.dash-panel-body { padding: 0; }

/* ---- Messages ------------------------------------------------- */
.dash-msg-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 20px;
    border-bottom: 1px solid var(--gray-100);
    text-decoration: none;
    transition: background .12s;
}
.dash-msg-item:last-child { border-bottom: none; }
.dash-msg-item:hover { background: var(--gray-50); }
.dash-msg-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: var(--blue-800);
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .85rem;
    flex-shrink: 0;
}
.dash-msg-avatar.unread { background: var(--gold-500); color: var(--blue-900); }
.dash-msg-info { flex: 1; min-width: 0; }
.dash-msg-name {
    font-weight: 600;
    font-size: .88rem;
    color: var(--text-main);
    display: flex;
    align-items: center;
    gap: 6px;
}
.dash-msg-subject {
    font-size: .8rem;
    color: var(--text-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-top: 2px;
}
.dash-msg-time {
    font-size: .72rem;
    color: var(--gray-400);
    font-family: var(--font-data);
    white-space: nowrap;
    flex-shrink: 0;
}
.dash-unread-dot {
    width: 8px; height: 8px; border-radius: 50%;
    background: var(--gold-500);
    flex-shrink: 0;
    margin-top: 5px;
}

/* ---- Badge non-lus -------------------------------------------- */
.badge-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 22px;
    padding: 0 6px;
    border-radius: 100px;
    font-size: .72rem;
    font-weight: 700;
    font-family: var(--font-data);
    background: #dc2626;
    color: #fff;
}

/* ---- Activité récente ----------------------------------------- */
.dash-activity-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 20px;
    border-bottom: 1px solid var(--gray-100);
}
.dash-activity-item:last-child { border-bottom: none; }
.dash-activity-dot {
    width: 8px; height: 8px; border-radius: 50%;
    flex-shrink: 0;
}
.dash-activity-label {
    flex: 1;
    font-size: .83rem;
    color: var(--text-main);
}
.dash-activity-user {
    font-size: .75rem;
    color: var(--text-muted);
}
.dash-activity-time {
    font-size: .72rem;
    color: var(--gray-400);
    font-family: var(--font-data);
    white-space: nowrap;
}

/* ---- Actualités récentes -------------------------------------- */
.dash-actu-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    border-bottom: 1px solid var(--gray-100);
    text-decoration: none;
    transition: background .12s;
}
.dash-actu-item:last-child { border-bottom: none; }
.dash-actu-item:hover { background: var(--gray-50); }
.dash-actu-num {
    width: 28px; height: 28px;
    border-radius: var(--radius-sm);
    background: var(--blue-800);
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-family: var(--font-data);
    font-size: .72rem;
    font-weight: 700;
    flex-shrink: 0;
}
.dash-actu-title {
    flex: 1;
    font-size: .85rem;
    font-weight: 600;
    color: var(--text-main);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.dash-actu-date {
    font-size: .72rem;
    color: var(--gray-400);
    font-family: var(--font-data);
    white-space: nowrap;
}

/* ---- Accès rapide -------------------------------------------- */
.dash-quick-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 12px;
    padding: 20px;
}
.dash-quick-link {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 18px 10px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-md);
    background: var(--white);
    text-decoration: none;
    text-align: center;
    transition: border-color .15s, background .15s, transform .15s;
}
.dash-quick-link:hover {
    border-color: var(--blue-600);
    background: #eff6ff;
    transform: translateY(-2px);
}
.dash-quick-link .ql-icon { font-size: 1.6rem; line-height: 1; }
.dash-quick-link .ql-label {
    font-size: .78rem;
    font-weight: 600;
    color: var(--text-main);
    line-height: 1.3;
}

/* ---- Responsive ---------------------------------------------- */
@media (max-width: 700px) {
    .dash-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    .dash-quick-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>

<!-- ============================================================ -->
<!-- BANNIÈRE BIENVENUE                                             -->
<!-- ============================================================ -->
<div class="dash-welcome">
    <div class="dash-welcome-text">
        <h2>Bonjour, <?= e(explode(' ', $adminCourant['nom'] ?? 'Administrateur')[0]) ?> 👋</h2>
        <p>Voici un aperçu de l'activité du site ENERCA en ce moment.</p>
    </div>
    <div class="dash-welcome-date">
        <strong><?= (new DateTime())->format('d/m/Y') ?></strong>
        <?= (new DateTime())->format('H:i') ?><br>
        <?php
        $jours = ['Sunday'=>'Dimanche','Monday'=>'Lundi','Tuesday'=>'Mardi',
                  'Wednesday'=>'Mercredi','Thursday'=>'Jeudi','Friday'=>'Vendredi','Saturday'=>'Samedi'];
        echo $jours[(new DateTime())->format('l')];
        ?>
    </div>
</div>

<!-- ============================================================ -->
<!-- KPIs                                                           -->
<!-- ============================================================ -->
<div class="dash-kpi-grid">
    <?php foreach ($kpis as $kpi): ?>
    <a href="<?= BASE_URL . $kpi['href'] ?>" class="dash-kpi"
       style="--kpi-color:<?= $kpi['color'] ?>;--kpi-bg:<?= $kpi['bg'] ?>;">
        <div class="dash-kpi-icon"><?= $kpi['icon'] ?></div>
        <div class="dash-kpi-value"><?= $kpi['value'] ?></div>
        <div class="dash-kpi-label"><?= $kpi['label'] ?></div>
    </a>
    <?php endforeach; ?>

    <!-- KPI Messages non lus (spécial) -->
    <a href="<?= BASE_URL ?>/admin/messages.php?filtre=non_traite" class="dash-kpi"
       style="--kpi-color:#dc2626;--kpi-bg:#fef2f2;">
        <div class="dash-kpi-icon">✉️</div>
        <div class="dash-kpi-value" style="color:#dc2626;"><?= $msgNonTraites ?></div>
        <div class="dash-kpi-label">Messages non lus</div>
    </a>
</div>

<!-- ============================================================ -->
<!-- GRILLE PRINCIPALE                                              -->
<!-- ============================================================ -->
<div class="dash-grid">

    <!-- Colonne gauche : Messages + Actualités récentes -->
    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- ---- Messages de contact ---- -->
        <div class="dash-panel">
            <div class="dash-panel-head">
                <h3>✉️ Derniers messages
                    <?php if ($msgNonTraites > 0): ?>
                        <span class="badge-count"><?= $msgNonTraites ?> non lu<?= $msgNonTraites > 1 ? 's' : '' ?></span>
                    <?php endif; ?>
                </h3>
                <a href="<?= BASE_URL ?>/admin/messages.php" class="btn btn-sm btn-ghost">Voir tout</a>
            </div>
            <div class="dash-panel-body">
                <?php if (empty($derniersMsg)): ?>
                    <p style="padding:20px;color:var(--gray-400);text-align:center;font-size:.85rem;">Aucun message reçu.</p>
                <?php else: ?>
                    <?php foreach ($derniersMsg as $msg): ?>
                    <?php $initiale = strtoupper(mb_substr($msg['nom'] ?? '?', 0, 1)); ?>
                    <a href="<?= BASE_URL ?>/admin/messages.php" class="dash-msg-item">
                        <?php if (!$msg['traite']): ?>
                            <div class="dash-unread-dot"></div>
                        <?php else: ?>
                            <div style="width:8px;"></div>
                        <?php endif; ?>
                        <div class="dash-msg-avatar <?= !$msg['traite'] ? 'unread' : '' ?>">
                            <?= e($initiale) ?>
                        </div>
                        <div class="dash-msg-info">
                            <div class="dash-msg-name">
                                <?= e($msg['nom']) ?>
                                <span class="tag" style="font-size:.68rem;padding:2px 7px;margin:0;">
                                    <?= e(labelCategorie($msg['categorie'] ?? '')) ?>
                                </span>
                            </div>
                            <div class="dash-msg-subject">
                                <?= e(mb_strimwidth($msg['sujet'] ?? $msg['message'] ?? '', 0, 70, '…')) ?>
                            </div>
                        </div>
                        <div class="dash-msg-time">
                            <?= date('d/m', strtotime($msg['created_at'])) ?><br>
                            <span style="color:var(--gray-300);"><?= date('H:i', strtotime($msg['created_at'])) ?></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ---- Actualités récentes ---- -->
        <div class="dash-panel">
            <div class="dash-panel-head">
                <h3>📰 Actualités récentes</h3>
                <a href="<?= BASE_URL ?>/admin/actualites.php" class="btn btn-sm btn-ghost">Gérer</a>
            </div>
            <div class="dash-panel-body">
                <?php if (empty($dernieresActu)): ?>
                    <p style="padding:20px;color:var(--gray-400);text-align:center;font-size:.85rem;">Aucune actualité publiée.</p>
                <?php else: ?>
                    <?php foreach ($dernieresActu as $i => $actu): ?>
                    <a href="<?= BASE_URL ?>/admin/actualites.php" class="dash-actu-item">
                        <div class="dash-actu-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></div>
                        <div class="dash-actu-title"><?= e($actu['titre']) ?></div>
                        <div class="dash-actu-date"><?= date('d/m/Y', strtotime($actu['created_at'])) ?></div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Colonne droite : Activité + Accès rapide -->
    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- ---- Activité récente (super_admin seulement) ---- -->
        <?php if (!empty($activiteRecente)): ?>
        <div class="dash-panel">
            <div class="dash-panel-head">
                <h3>🕐 Activité récente</h3>
                <a href="<?= BASE_URL ?>/admin/historique.php" class="btn btn-sm btn-ghost">Historique</a>
            </div>
            <div class="dash-panel-body">
                <?php foreach ($activiteRecente as $act): ?>
                <div class="dash-activity-item">
                    <div class="dash-activity-dot" style="background:<?= actionColor($act['action']) ?>;"></div>
                    <div style="flex:1;min-width:0;">
                        <div class="dash-activity-label"><?= e(labelCourt($act['action'])) ?></div>
                        <div class="dash-activity-user"><?= e($act['user_nom'] ?? '—') ?></div>
                    </div>
                    <div class="dash-activity-time"><?= date('H:i', strtotime($act['created_at'])) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ---- Accès rapide ---- -->
        <div class="dash-panel">
            <div class="dash-panel-head">
                <h3>⚡ Accès rapide</h3>
            </div>
            <div class="dash-quick-grid">
                <a href="<?= BASE_URL ?>/admin/actualites.php?action=nouveau"  class="dash-quick-link"><span class="ql-icon">📰</span><span class="ql-label">Nouvelle actualité</span></a>
                <a href="<?= BASE_URL ?>/admin/medias.php?action=nouveau"      class="dash-quick-link"><span class="ql-icon">🎞️</span><span class="ql-label">Ajouter un média</span></a>
                <a href="<?= BASE_URL ?>/admin/documents.php"                  class="dash-quick-link"><span class="ql-icon">📄</span><span class="ql-label">Documents</span></a>
                <a href="<?= BASE_URL ?>/admin/messages.php"                   class="dash-quick-link"><span class="ql-icon">✉️</span><span class="ql-label">Messages</span></a>
                <a href="<?= BASE_URL ?>/admin/infrastructures.php"            class="dash-quick-link"><span class="ql-icon">🏗️</span><span class="ql-label">Infrastructures</span></a>
                <a href="<?= BASE_URL ?>/admin/projets.php"                    class="dash-quick-link"><span class="ql-icon">📁</span><span class="ql-label">Projets</span></a>
                <a href="<?= BASE_URL ?>/admin/gouvernance.php"                class="dash-quick-link"><span class="ql-icon">🏛️</span><span class="ql-label">Gouvernance</span></a>
                <a href="<?= BASE_URL ?>/admin/statistiques.php"               class="dash-quick-link"><span class="ql-icon">📈</span><span class="ql-label">Chiffres clés</span></a>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
