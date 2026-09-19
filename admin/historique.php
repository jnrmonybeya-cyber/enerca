<?php
/**
 * ENERCA — Historique des actions back-office
 * Accessible uniquement par le super_admin.
 * Affiche les 10 dernières modifications/ajouts ainsi qu'une liste
 * paginée et filtrable de toutes les actions enregistrées.
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';

/* ── Accès réservé au super_admin ─────────────────────────────── */
if (($adminCourant['role'] ?? '') !== 'super_admin') {
    http_response_code(403);
    require_once __DIR__ . '/inc_layout_top.php';
    echo '<div class="alert alert-error">⛔ Cette section est réservée au Super Administrateur.</div>';
    require_once __DIR__ . '/inc_layout_bottom.php';
    exit;
}

$pageTitle  = "Historique des actions";
$activeMenu = 'historique';

/* ── Seuil de purge automatique ───────────────────────────────── */
define('HISTORIQUE_MAX', 100);

/* ── Action : purge manuelle déclenchée par le super_admin ──────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'purger_historique') {
    csrf_verify();
    try {
        $nb = db()->query("SELECT COUNT(*) FROM historique_actions")->fetchColumn();
        if ($nb > 0) {
            /* Conserve les 20 entrées les plus récentes après une purge manuelle */
            db()->exec(
                "DELETE FROM historique_actions
                 WHERE id NOT IN (
                     SELECT id FROM (
                         SELECT id FROM historique_actions ORDER BY created_at DESC LIMIT 20
                     ) AS t
                 )"
            );
            journaliser('historique_purge', $adminCourant['id']);
        }
    } catch (Throwable $e) { /* silencieux */ }
    header('Location: ' . BASE_URL . '/admin/historique.php?purged=1');
    exit;
}

/* ── Purge automatique : si > 100 entrées, ne garder que les 100 plus récentes ── */
try {
    $nbTotal = (int)db()->query("SELECT COUNT(*) FROM historique_actions")->fetchColumn();
    if ($nbTotal > HISTORIQUE_MAX) {
        db()->exec(
            "DELETE FROM historique_actions
             WHERE id NOT IN (
                 SELECT id FROM (
                     SELECT id FROM historique_actions
                     ORDER BY created_at DESC
                     LIMIT " . HISTORIQUE_MAX . "
                 ) AS t
             )"
        );
        /* On note la purge automatique dans le journal */
        journaliser('historique_purge_auto', $adminCourant['id']);
        $nbTotal = HISTORIQUE_MAX;
    }
} catch (Throwable $e) { $nbTotal = 0; }

/* ── Créer la table si elle n'existe pas encore (auto-migration) ── */
try {
    db()->exec("CREATE TABLE IF NOT EXISTS `historique_actions` (
        `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
        `user_id`    INT UNSIGNED  NOT NULL,
        `action`     VARCHAR(120)  NOT NULL,
        `details`    TEXT          NULL,
        `ip`         VARCHAR(45)   NOT NULL DEFAULT '',
        `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        INDEX `idx_user`    (`user_id`),
        INDEX `idx_action`  (`action`),
        INDEX `idx_created` (`created_at`),
        CONSTRAINT `fk_historique_user`
            FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
            ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {
    /* Si FK impossible (MyISAM ou autre), créer sans contrainte */
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `historique_actions` (
            `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
            `user_id`    INT UNSIGNED  NOT NULL,
            `action`     VARCHAR(120)  NOT NULL,
            `details`    TEXT          NULL,
            `ip`         VARCHAR(45)   NOT NULL DEFAULT '',
            `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_user`    (`user_id`),
            INDEX `idx_action`  (`action`),
            INDEX `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e2) { /* silencieux */ }
}

/* ── Filtres ──────────────────────────────────────────────────── */
$filtreUser   = (int)($_GET['user_id'] ?? 0);
$filtreAction = trim($_GET['action']   ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$parPage      = 25;
$offset       = ($page - 1) * $parPage;

/* ── 10 dernières actions (tous utilisateurs) ─────────────────── */
$dernieres = [];
try {
    $dernieres = db()->query(
        "SELECT h.*, u.nom AS user_nom, u.role AS user_role
         FROM historique_actions h
         LEFT JOIN users u ON u.id = h.user_id
         ORDER BY h.created_at DESC
         LIMIT 10"
    )->fetchAll();
} catch (Throwable $e) { $dernieres = []; }

/* ── Liste des utilisateurs pour le filtre ───────────────────── */
$utilisateurs = [];
try {
    $utilisateurs = db()->query(
        "SELECT DISTINCT u.id, u.nom, u.role
         FROM users u
         INNER JOIN historique_actions h ON h.user_id = u.id
         ORDER BY u.nom ASC"
    )->fetchAll();
} catch (Throwable $e) { $utilisateurs = []; }

/* ── Construction de la requête principale ─────────────────────── */
$where  = [];
$params = [];
if ($filtreUser)            { $where[] = 'h.user_id = ?';       $params[] = $filtreUser; }
if ($filtreAction !== '')   { $where[] = 'h.action LIKE ?';     $params[] = "%$filtreAction%"; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total     = 0;
$historique = [];
try {
    $stmtC = db()->prepare(
        "SELECT COUNT(*) FROM historique_actions h $whereSQL"
    );
    $stmtC->execute($params);
    $total = (int)$stmtC->fetchColumn();

    $stmtL = db()->prepare(
        "SELECT h.*, u.nom AS user_nom, u.role AS user_role
         FROM historique_actions h
         LEFT JOIN users u ON u.id = h.user_id
         $whereSQL
         ORDER BY h.created_at DESC
         LIMIT $parPage OFFSET $offset"
    );
    $stmtL->execute($params);
    $historique = $stmtL->fetchAll();
} catch (Throwable $e) { $historique = []; }

$totalPages = max(1, (int)ceil($total / $parPage));

/* ── Labels lisibles pour les actions ────────────────────────── */
function labelAction(string $action): string {
    $map = [
        // Actualités
        'actualite_ajoutee'          => 'Actualité ajoutée',
        'actualite_modifiee'         => 'Actualité modifiée',
        'actualite_supprimee'        => 'Actualité supprimée',
        // Branchements
        'branchement_enregistre'     => 'Branchement enregistré',
        'branchement_supprime'       => 'Branchement supprimé',
        // Documents
        'document_ajoute'            => 'Document ajouté',
        'document_supprime'          => 'Document supprimé',
        // Gouvernance
        'gouv_cree'                  => 'Membre gouvernance ajouté',
        'gouv_modifie'               => 'Membre gouvernance modifié',
        'gouv_supprime'              => 'Membre gouvernance supprimé',
        // Histoire
        'histoire_evenement_cree'    => 'Événement historique créé',
        'histoire_evenement_modifie' => 'Événement historique modifié',
        'histoire_evenement_supprime'=> 'Événement historique supprimé',
        // Infrastructures
        'infrastructure_enregistree' => 'Infrastructure enregistrée',
        'infrastructure_supprimee'   => 'Infrastructure supprimée',
        // Médias
        'media_ajoute'               => 'Média ajouté',
        'media_supprime'             => 'Média supprimé',
        // Messages
        'message_contact_traite'     => 'Message marqué traité',
        'message_contact_non_traite' => 'Message marqué non traité',
        'message_contact_supprime'   => 'Message supprimé',
        // Métiers
        'metier_cree'                => 'Métier créé',
        'metier_modifie'             => 'Métier modifié',
        'metier_supprime'            => 'Métier supprimé',
        // Partenaires
        'partenaire_enregistre'      => 'Partenaire enregistré',
        'partenaire_supprime'        => 'Partenaire supprimé',
        // Projets
        'projet_enregistre'          => 'Projet enregistré',
        'projet_supprime'            => 'Projet supprimé',
        // Statistiques
        'stat_creee'                 => 'Statistique créée',
        'stat_modifiee'              => 'Statistique modifiée',
        'stat_supprimee'             => 'Statistique supprimée',
        // Utilisateurs
        'utilisateur_enregistre'     => 'Utilisateur enregistré',
        'utilisateur_supprime'       => 'Utilisateur supprimé',
        // Contenu
        'contenu_enerca_modifie'     => 'Contenu ENERCA modifié',
        'contenu_metiers_modifie'    => 'Contenu Métiers modifié',
        // Connexion / déconnexion
        'admin_connexion'            => 'Connexion au back-office',
        'admin_deconnexion'          => 'Déconnexion du back-office',
        // Rate-limit
        'rate_limit_bloque'          => 'Tentative bloquée (rate-limit)',
        // Purge historique
        'historique_purge'           => 'Purge manuelle de l\'historique',
        'historique_purge_auto'      => 'Purge automatique de l\'historique (seuil 100)',
    ];
    // Gestion des suffixes dynamiques (ex: contenu_metiers_modifie_xxx)
    foreach ($map as $k => $v) {
        if (str_starts_with($action, $k)) return $v;
    }
    return ucfirst(str_replace('_', ' ', $action));
}

/* ── Couleur de badge selon le rôle ──────────────────────────── */
function badgeRole(string $role): string {
    return match($role) {
        'super_admin' => 'background:#ede9fe;color:#7c3aed;',
        'admin'       => 'background:#dbeafe;color:#1d4ed8;',
        'redacteur'   => 'background:#d1fae5;color:#065f46;',
        default       => 'background:#f1f5f9;color:#475569;',
    };
}

require_once __DIR__ . '/inc_layout_top.php';
?>

<style>
.hist-10 {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 12px;
    margin-bottom: 32px;
}
.hist-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 14px 16px;
    border-left: 4px solid var(--blue-600);
    transition: box-shadow .15s;
}
.hist-card:hover { box-shadow: var(--shadow-md); }
.hist-card-action { font-weight: 600; font-size: .9rem; color: var(--text-main); margin-bottom: 4px; }
.hist-card-meta   { font-size: .78rem; color: var(--gray-500); display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
.hist-badge-role  { padding: 2px 8px; border-radius: 20px; font-size: .72rem; font-weight: 700; }
.hist-filters     { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px; }
.hist-filters .form-group { margin-bottom: 0; }
.pagination       { display: flex; gap: 6px; justify-content: center; margin-top: 20px; flex-wrap: wrap; }
.page-btn         { padding: 6px 12px; border-radius: 6px; border: 1px solid var(--border); background: var(--white); cursor: pointer; font-size: .85rem; color: var(--text-main); text-decoration: none; }
.page-btn.active  { background: var(--blue-700); color: #fff; border-color: var(--blue-700); }
.page-btn:hover:not(.active) { background: var(--gray-50); }

/* Barre de progression du seuil */
.hist-quota-bar-wrap {
    background: var(--gray-100);
    border-radius: 100px;
    height: 8px;
    overflow: hidden;
    margin: 8px 0 4px;
    flex: 1;
    min-width: 120px;
}
.hist-quota-bar {
    height: 100%;
    border-radius: 100px;
    transition: width .4s ease, background .3s;
}
.hist-quota-bar.low    { background: var(--success, #16a34a); }
.hist-quota-bar.medium { background: var(--warning, #d97706); }
.hist-quota-bar.high   { background: var(--danger,  #dc2626); }
</style>

<!-- ============================================================ -->
<!-- BLOC 1 : 10 dernières actions                                  -->
<!-- ============================================================ -->
<?php if (isset($_GET['purged'])): ?>
    <div class="alert alert-success" style="margin-bottom:16px;">
        ✅ Historique purgé — seules les 20 entrées les plus récentes ont été conservées.
    </div>
<?php endif; ?>

<?php
/* Recalcule le total après purge auto éventuelle */
try { $nbActuel = (int)db()->query("SELECT COUNT(*) FROM historique_actions")->fetchColumn(); }
catch (Throwable $e) { $nbActuel = 0; }
$pct        = min(100, (int)round($nbActuel / HISTORIQUE_MAX * 100));
$barClass   = $pct >= 90 ? 'high' : ($pct >= 60 ? 'medium' : 'low');
$pctLabel   = $nbActuel . ' / ' . HISTORIQUE_MAX . ' actions (' . $pct . ' %)';
?>

<div class="admin-panel" style="margin-bottom:28px;">
    <div class="admin-panel-head" style="flex-wrap:wrap;gap:12px;">
        <div>
            <h3 style="margin:0;">🕐 10 dernières actions</h3>
            <!-- Barre de quota -->
            <div style="display:flex;align-items:center;gap:10px;margin-top:6px;">
                <div class="hist-quota-bar-wrap">
                    <div class="hist-quota-bar <?= $barClass ?>" style="width:<?= $pct ?>%;"></div>
                </div>
                <span style="font-size:.78rem;color:<?= $pct >= 90 ? 'var(--danger)' : 'var(--text-muted)' ?>;white-space:nowrap;font-family:var(--font-data);">
                    <?= $pctLabel ?>
                </span>
            </div>
            <?php if ($pct >= 90): ?>
                <p style="font-size:.78rem;color:var(--danger);margin:4px 0 0;">
                    ⚠️ Seuil bientôt atteint — une purge automatique se déclenchera à <?= HISTORIQUE_MAX ?> actions.
                </p>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/admin/historique.php" class="btn btn-sm btn-ghost">🔄 Actualiser</a>
            <!-- Purge manuelle -->
            <form method="post" onsubmit="return confirm('Purger l\'historique ? Seules les 20 entrées les plus récentes seront conservées.');" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="purger_historique">
                <button type="submit" class="btn btn-sm"
                        style="color:var(--danger);border-color:#f3caca;"
                        title="Supprime toutes les entrées sauf les 20 dernières">
                    🗑 Purger manuellement
                </button>
            </form>
        </div>
    </div>
    <?php if (empty($dernieres)): ?>
        <p style="color:var(--gray-400);padding:16px 0;">Aucune action enregistrée pour le moment.</p>
    <?php else: ?>
    <div class="hist-10">
        <?php foreach ($dernieres as $h): ?>
        <div class="hist-card">
            <div class="hist-card-action"><?= e(labelAction($h['action'])) ?></div>
            <div class="hist-card-meta">
                <strong><?= e($h['user_nom'] ?? 'Utilisateur #' . $h['user_id']) ?></strong>
                <span class="hist-badge-role" style="<?= badgeRole($h['user_role'] ?? '') ?>">
                    <?= e(match($h['user_role'] ?? '') {
                        'super_admin' => 'Super Admin',
                        'admin'       => 'Admin',
                        'redacteur'   => 'Rédacteur',
                        default       => $h['user_role'] ?? '?'
                    }) ?>
                </span>
                <span>·</span>
                <span><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- ============================================================ -->
<!-- BLOC 2 : Historique complet filtrable                          -->
<!-- ============================================================ -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">📋 Historique complet
            <span style="font-size:.8rem;font-weight:400;color:var(--text-muted);margin-left:8px;">
                <?= $total ?> entrée<?= $total > 1 ? 's' : '' ?>
                <span style="color:var(--gray-400);font-family:var(--font-data);"> · max <?= HISTORIQUE_MAX ?></span>
            </span>
        </h3>
    </div>

    <!-- Filtres -->
    <form method="get" class="hist-filters">
        <div class="form-group">
            <label for="filtreUser" style="font-size:.82rem;font-weight:600;">Utilisateur</label>
            <select name="user_id" id="filtreUser" class="form-control" style="min-width:180px;">
                <option value="0">Tous les utilisateurs</option>
                <?php foreach ($utilisateurs as $u): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= $filtreUser === (int)$u['id'] ? 'selected' : '' ?>>
                        <?= e($u['nom']) ?> (<?= e($u['role']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="filtreAction" style="font-size:.82rem;font-weight:600;">Action</label>
            <input type="text" name="action" id="filtreAction" class="form-control"
                   value="<?= e($filtreAction) ?>"
                   placeholder="ex: actualite, document…"
                   style="min-width:180px;">
        </div>
        <div style="display:flex;gap:8px;align-self:flex-end;">
            <button type="submit" class="btn btn-primary btn-sm">🔍 Filtrer</button>
            <?php if ($filtreUser || $filtreAction !== ''): ?>
                <a href="<?= BASE_URL ?>/admin/historique.php" class="btn btn-ghost btn-sm">✕ Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tableau -->
    <?php if (empty($historique)): ?>
        <p style="color:var(--gray-400);padding:20px 0;">Aucune action trouvée pour ces critères.</p>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Utilisateur</th>
                <th>Rôle</th>
                <th>Action</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($historique as $h): ?>
            <tr>
                <td style="font-size:.82rem;white-space:nowrap;color:var(--gray-500);">
                    <?= date('d/m/Y', strtotime($h['created_at'])) ?><br>
                    <span style="font-family:var(--font-data);font-size:.78rem;"><?= date('H:i:s', strtotime($h['created_at'])) ?></span>
                </td>
                <td><strong><?= e($h['user_nom'] ?? 'ID ' . $h['user_id']) ?></strong></td>
                <td>
                    <span class="hist-badge-role" style="<?= badgeRole($h['user_role'] ?? '') ?>">
                        <?= e(match($h['user_role'] ?? '') {
                            'super_admin' => 'Super Admin',
                            'admin'       => 'Admin',
                            'redacteur'   => 'Rédacteur',
                            default       => $h['user_role'] ?? '—'
                        }) ?>
                    </span>
                </td>
                <td>
                    <span class="tag" style="font-size:.78rem;"><?= e(labelAction($h['action'])) ?></span>
                </td>
                <td style="font-family:var(--font-data);font-size:.78rem;color:var(--gray-400);">
                    <?= e($h['ip']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php
        $buildUrl = function(int $p) use ($filtreUser, $filtreAction): string {
            return '?' . http_build_query(array_filter([
                'user_id' => $filtreUser ?: null,
                'action'  => $filtreAction ?: null,
                'page'    => $p,
            ]));
        };
        if ($page > 1): ?>
            <a href="<?= $buildUrl($page - 1) ?>" class="page-btn">‹</a>
        <?php endif;
        for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
            <a href="<?= $buildUrl($i) ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor;
        if ($page < $totalPages): ?>
            <a href="<?= $buildUrl($page + 1) ?>" class="page-btn">›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
