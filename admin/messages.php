<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';

$pageTitle  = "Messages de contact";
$activeMenu = 'messages';

/*
 * Règles d'accès :
 *  - super_admin / admin : accès complet (marquer traité, supprimer)
 *  - redacteur           : lecture + réponse par e-mail UNIQUEMENT
 *                          Ne peut PAS supprimer ni changer de statut
 */
$estRedacteur = $adminCourant['role'] === 'redacteur';

// ----------------------------------------------------------------
// Actions POST : marquer comme traité / non traité, supprimer
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    /* Rédacteur : toute action POST est interdite */
    if ($estRedacteur) {
        http_response_code(403);
        $filtre = $_POST['filtre_redirect'] ?? '';
        header('Location: ' . BASE_URL . '/admin/messages.php' . ($filtre ? '?filtre=' . urlencode($filtre) : ''));
        exit;
    }

    if ($id > 0) {
        if ($action === 'traiter') {
            db()->prepare("UPDATE messages_contact SET traite = 1 WHERE id = ?")->execute([$id]);
            journaliser('message_contact_traite', $adminCourant['id'] ?? null);
        } elseif ($action === 'non_traiter') {
            db()->prepare("UPDATE messages_contact SET traite = 0 WHERE id = ?")->execute([$id]);
            journaliser('message_contact_non_traite', $adminCourant['id'] ?? null);
        } elseif ($action === 'supprimer') {
            // Supprimer la photo associée si elle existe
            try {
                $colonnes = db()->query("SHOW COLUMNS FROM messages_contact LIKE 'photo'")->fetchAll();
                if (!empty($colonnes)) {
                    $stmt = db()->prepare("SELECT photo FROM messages_contact WHERE id = ?");
                    $stmt->execute([$id]);
                    $msg = $stmt->fetch();
                    if ($msg && !empty($msg['photo'])) {
                        $chemin = __DIR__ . '/../assets/uploads/' . $msg['photo'];
                        if (file_exists($chemin)) {
                            unlink($chemin);
                        }
                    }
                }
            } catch (Throwable $e) {}
            db()->prepare("DELETE FROM messages_contact WHERE id = ?")->execute([$id]);
            journaliser('message_contact_supprime', $adminCourant['id'] ?? null);
        }
    }

    // Redirection pour éviter le re-POST sur F5
    $filtre = $_POST['filtre_redirect'] ?? '';
    header('Location: ' . BASE_URL . '/admin/messages.php' . ($filtre ? '?filtre=' . urlencode($filtre) : ''));
    exit;
}

// ----------------------------------------------------------------
// Filtres et pagination
// ----------------------------------------------------------------
$filtre   = $_GET['filtre'] ?? 'tous';
$page     = max(1, (int) ($_GET['page'] ?? 1));
$parPage  = 20;
$offset   = ($page - 1) * $parPage;

$categoriesValides = ['question_generale','panne','branchement','facturation','reclamation','partenariat'];
$filtresStatut     = ['tous', 'non_traite', 'traite'];

// Sécurisation des filtres
if (!in_array($filtre, array_merge($filtresStatut, $categoriesValides), true)) {
    $filtre = 'tous';
}

// Construction de la clause WHERE
$whereClause = '1=1';
$params      = [];

if ($filtre === 'non_traite') {
    $whereClause .= ' AND traite = 0';
} elseif ($filtre === 'traite') {
    $whereClause .= ' AND traite = 1';
} elseif (in_array($filtre, $categoriesValides, true)) {
    $whereClause .= ' AND categorie = ?';
    $params[]     = $filtre;
}

// Comptage total
$total = 0;
try {
    $stmtCount = db()->prepare("SELECT COUNT(*) FROM messages_contact WHERE $whereClause");
    $stmtCount->execute($params);
    $total = (int) $stmtCount->fetchColumn();
} catch (Throwable $e) {}

$totalPages = max(1, (int) ceil($total / $parPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $parPage;

// Récupération des messages
$messages = [];
try {
    // Vérifie si la colonne photo existe
    $aPhoto    = !empty(db()->query("SHOW COLUMNS FROM messages_contact LIKE 'photo'")->fetchAll());
    $selectSQL = $aPhoto
        ? "SELECT id, nom, email, telephone, categorie, sujet, message, photo, traite, created_at"
        : "SELECT id, nom, email, telephone, categorie, sujet, message, NULL AS photo, traite, created_at";

    $stmtMsg = db()->prepare("$selectSQL FROM messages_contact WHERE $whereClause ORDER BY created_at DESC LIMIT $parPage OFFSET $offset");
    $stmtMsg->execute($params);
    $messages = $stmtMsg->fetchAll();
} catch (Throwable $e) { $messages = []; }

// Compteurs par statut pour les badges
$nbNonTraites = 0;
$nbTotal      = 0;
try {
    $nbTotal      = (int) db()->query("SELECT COUNT(*) FROM messages_contact")->fetchColumn();
    $nbNonTraites = (int) db()->query("SELECT COUNT(*) FROM messages_contact WHERE traite = 0")->fetchColumn();
} catch (Throwable $e) {}

// Labels catégories
$labelsCategories = [
    'question_generale' => 'Question générale',
    'panne'             => 'Panne',
    'branchement'       => 'Branchement',
    'facturation'       => 'Facturation',
    'reclamation'       => 'Réclamation',
    'partenariat'       => 'Partenariat',
];

require_once __DIR__ . '/inc_layout_top.php';
?>

<style>
/* ---- Page Messages ---- */
.msg-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 20px;
}
.msg-filter-btn {
    padding: 6px 14px;
    border: 1px solid var(--border);
    border-radius: 20px;
    background: var(--white);
    color: var(--text-main);
    font-size: .85rem;
    cursor: pointer;
    text-decoration: none;
    transition: background .15s, border-color .15s, color .15s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.msg-filter-btn:hover {
    background: var(--gray-50);
    border-color: var(--blue-600);
    color: var(--blue-600);
}
.msg-filter-btn.active {
    background: var(--blue-600);
    border-color: var(--blue-600);
    color: #fff;
}
.msg-badge {
    background: rgba(255,255,255,.3);
    border-radius: 10px;
    padding: 1px 7px;
    font-size: .75rem;
    font-weight: 600;
}
.msg-filter-btn:not(.active) .msg-badge {
    background: var(--gray-100);
    color: var(--gray-500);
}
.msg-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 16px 20px;
    margin-bottom: 12px;
    transition: box-shadow .15s;
}
.msg-card:hover {
    box-shadow: var(--shadow-md);
}
.msg-card.non-traite {
    border-left: 4px solid var(--blue-600);
}
.msg-card.traite {
    border-left: 4px solid #16a34a;
    opacity: .85;
}
.msg-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 10px;
}
.msg-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
    font-size: .82rem;
    color: var(--gray-500);
    margin-top: 4px;
}
.msg-meta a { color: var(--blue-600); text-decoration: none; }
.msg-meta a:hover { text-decoration: underline; }
.msg-body {
    background: var(--gray-50);
    border-radius: var(--radius-sm);
    padding: 10px 14px;
    font-size: .9rem;
    color: var(--text-main);
    line-height: 1.6;
    white-space: pre-wrap;
    word-break: break-word;
    margin-bottom: 10px;
}
.msg-photo-thumb {
    max-height: 160px;
    max-width: 280px;
    border-radius: var(--radius-sm);
    object-fit: cover;
    cursor: pointer;
    transition: opacity .15s;
}
.msg-photo-thumb:hover { opacity: .85; }
.msg-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}
/* Lightbox photo */
.lightbox-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.85);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}
.lightbox-overlay.open {
    display: flex;
}
.lightbox-overlay img {
    max-width: 90vw;
    max-height: 88vh;
    border-radius: 8px;
    object-fit: contain;
    box-shadow: 0 8px 40px rgba(0,0,0,.5);
}
.lightbox-close {
    position: absolute;
    top: 20px;
    right: 24px;
    color: #fff;
    font-size: 2rem;
    cursor: pointer;
    background: none;
    border: none;
    line-height: 1;
}
/* Pagination */
.pagination {
    display: flex;
    gap: 6px;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 24px;
}
.pagination a, .pagination span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    font-size: .85rem;
    text-decoration: none;
    color: var(--text-main);
    background: var(--white);
    transition: background .13s, border-color .13s;
}
.pagination a:hover {
    background: var(--gray-50);
    border-color: var(--blue-600);
    color: var(--blue-600);
}
.pagination span.current {
    background: var(--blue-600);
    border-color: var(--blue-600);
    color: #fff;
}
.pagination span.disabled {
    opacity: .4;
    cursor: default;
}
</style>

<?php if ($estRedacteur): ?>
<div class="alert" style="background:#eff6ff;border-left:4px solid #3b82f6;color:#1e3a5f;margin-bottom:18px;font-size:.88rem;">
    ℹ️ <strong>Accès Rédacteur :</strong> Vous pouvez consulter les messages et y répondre par e-mail.
    Les actions de suppression et de marquage sont réservées aux administrateurs.
</div>
<?php endif; ?>

<!-- En-tête + compteur -->
<div class="admin-panel" style="margin-bottom:0;">
    <div class="admin-panel-head" style="flex-wrap:wrap;gap:12px;">
        <div>
            <h2 style="margin:0;font-size:1.1rem;">Messages des visiteurs</h2>
            <p style="margin:4px 0 0;color:var(--gray-500);font-size:.85rem;">
                <?= $nbTotal ?> message<?= $nbTotal > 1 ? 's' : '' ?> au total
                <?php if ($nbNonTraites > 0): ?>
                    &mdash; <strong style="color:var(--blue-600);"><?= $nbNonTraites ?> non traité<?= $nbNonTraites > 1 ? 's' : '' ?></strong>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="msg-filters" style="margin-top:16px;">
    <?php
    $lienBase = BASE_URL . '/admin/messages.php';
    $filtresBoutons = [
        'tous'       => ['label' => 'Tous', 'count' => $nbTotal],
        'non_traite' => ['label' => 'Non traités', 'count' => $nbNonTraites],
        'traite'     => ['label' => 'Traités', 'count' => $nbTotal - $nbNonTraites],
    ];
    foreach ($filtresBoutons as $key => $fb):
        $isActive = $filtre === $key;
    ?>
        <a href="<?= $lienBase ?>?filtre=<?= urlencode($key) ?>"
           class="msg-filter-btn <?= $isActive ? 'active' : '' ?>">
            <?= e($fb['label']) ?>
            <span class="msg-badge"><?= (int) $fb['count'] ?></span>
        </a>
    <?php endforeach; ?>

    <span style="color:var(--gray-300);align-self:center;">|</span>

    <?php foreach ($labelsCategories as $key => $label):
        $isActive = $filtre === $key;
    ?>
        <a href="<?= $lienBase ?>?filtre=<?= urlencode($key) ?>"
           class="msg-filter-btn <?= $isActive ? 'active' : '' ?>">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Liste des messages -->
<?php if (empty($messages)): ?>
    <div class="admin-panel" style="text-align:center;padding:48px 24px;color:var(--gray-400);">
        <p style="font-size:2rem;margin-bottom:8px;">📭</p>
        <p>Aucun message<?= $filtre !== 'tous' ? ' dans ce filtre' : '' ?>.</p>
    </div>
<?php else: ?>
    <?php foreach ($messages as $msg): ?>
        <?php $estTraite = (bool) $msg['traite']; ?>
        <div class="msg-card <?= $estTraite ? 'traite' : 'non-traite' ?>">
            <div class="msg-card-head">
                <div>
                    <strong style="font-size:.95rem;"><?= e($msg['nom']) ?></strong>
                    <?php if (!$estTraite): ?>
                        <span class="tag" style="background:#dbeafe;color:#1d4ed8;font-size:.75rem;margin-left:6px;">Nouveau</span>
                    <?php else: ?>
                        <span class="tag" style="background:#dcfce7;color:#15803d;font-size:.75rem;margin-left:6px;">Traité</span>
                    <?php endif; ?>
                    <div class="msg-meta">
                        <a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a>
                        <?php if (!empty($msg['telephone'])): ?>
                            <span>·</span>
                            <span><?= e($msg['telephone']) ?></span>
                        <?php endif; ?>
                        <span>·</span>
                        <span class="tag" style="font-size:.75rem;"><?= e($labelsCategories[$msg['categorie']] ?? $msg['categorie']) ?></span>
                        <?php if (!empty($msg['sujet'])): ?>
                            <span>·</span>
                            <em><?= e($msg['sujet']) ?></em>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="font-size:.8rem;color:var(--gray-400);white-space:nowrap;">
                    <?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?>
                </div>
            </div>

            <!-- Corps du message -->
            <div class="msg-body"><?= e($msg['message']) ?></div>

            <!-- Photo jointe -->
            <?php if (!empty($msg['photo'])): ?>
                <div style="margin-bottom:10px;">
                    <p style="font-size:.8rem;color:var(--gray-500);margin-bottom:6px;">📎 Photo jointe :</p>
                    <img src="<?= BASE_URL ?>/assets/uploads/<?= e($msg['photo']) ?>"
                         alt="Photo jointe par <?= e($msg['nom']) ?>"
                         class="msg-photo-thumb"
                         onclick="ouvrirLightbox(this.src)"
                         loading="lazy">
                </div>
            <?php endif; ?>

            <!-- Actions -->
            <div class="msg-actions">
                <?php if (!$estRedacteur): ?>
                <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                    <input type="hidden" name="filtre_redirect" value="<?= e($filtre) ?>">
                    <?php if (!$estTraite): ?>
                        <input type="hidden" name="action" value="traiter">
                        <button type="submit" class="btn btn-sm" style="background:#16a34a;color:#fff;border-color:#16a34a;">
                            ✓ Marquer comme traité
                        </button>
                    <?php else: ?>
                        <input type="hidden" name="action" value="non_traiter">
                        <button type="submit" class="btn btn-sm btn-ghost">
                            ↩ Marquer non traité
                        </button>
                    <?php endif; ?>
                </form>
                <?php endif; ?>

                <a href="mailto:<?= e($msg['email']) ?>?subject=Re: <?= e(rawurlencode($msg['sujet'] ?: 'Votre message ENERCA')) ?>"
                   class="btn btn-sm btn-ghost">
                    ✉️ Répondre par e-mail
                </a>

                <?php if (!$estRedacteur): ?>
                <form method="post" style="display:inline;"
                      onsubmit="return confirm('Supprimer définitivement ce message ?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="filtre_redirect" value="<?= e($filtre) ?>">
                    <button type="submit" class="btn btn-sm"
                            style="background:#fee2e2;color:#dc2626;border-color:#fca5a5;">
                        🗑 Supprimer
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination des messages">
            <?php if ($page > 1): ?>
                <a href="?filtre=<?= urlencode($filtre) ?>&page=<?= $page - 1 ?>">‹</a>
            <?php else: ?>
                <span class="disabled">‹</span>
            <?php endif; ?>

            <?php
            $debut = max(1, $page - 2);
            $fin   = min($totalPages, $page + 2);
            if ($debut > 1) echo '<span>…</span>';
            for ($i = $debut; $i <= $fin; $i++):
            ?>
                <?php if ($i === $page): ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="?filtre=<?= urlencode($filtre) ?>&page=<?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($fin < $totalPages) echo '<span>…</span>'; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?filtre=<?= urlencode($filtre) ?>&page=<?= $page + 1 ?>">›</a>
            <?php else: ?>
                <span class="disabled">›</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<!-- Lightbox photo -->
<div class="lightbox-overlay" id="lightboxOverlay" onclick="fermerLightbox()">
    <button class="lightbox-close" onclick="fermerLightbox()" aria-label="Fermer">✕</button>
    <img src="" id="lightboxImg" alt="Photo en plein écran">
</div>

<script>
function ouvrirLightbox(src) {
    document.getElementById('lightboxImg').src = src;
    document.getElementById('lightboxOverlay').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function fermerLightbox() {
    document.getElementById('lightboxOverlay').classList.remove('open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') fermerLightbox();
});
</script>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
