<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';

/* Rédacteur → accès refusé */
if (($adminCourant['role'] ?? '') === 'redacteur') {
    header('Location: ' . BASE_URL . '/admin/messages.php'); exit;
}

$activeMenu = 'signalements';

/* ------------------------------------------------------------------ */
/* Changement de statut                                                  */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'changer_statut') {
    csrf_verify();
    $id     = (int)$_POST['id'];
    $statut = $_POST['statut'] ?? '';
    $statutsOk = ['en_attente', 'en_cours', 'resolu'];
    if ($id && in_array($statut, $statutsOk)) {
        try {
            $stmt = db()->prepare("UPDATE tickets_panne SET statut = ? WHERE id = ?");
            $stmt->execute([$statut, $id]);
            journaliser('ticket_statut_change', $adminCourant['id']);
        } catch (Throwable $e) {}
    }
    header('Location: ' . BASE_URL . '/admin/signalements.php?' . http_build_query(array_filter([
        'statut'  => $_GET['statut']  ?? '',
        'search'  => $_GET['search']  ?? '',
        'page'    => $_GET['page']    ?? '',
    ]))); exit;
}

/* ------------------------------------------------------------------ */
/* Filtres & pagination                                                  */
/* ------------------------------------------------------------------ */
$filtreStatut = $_GET['statut'] ?? 'tous';
$search       = trim($_GET['search'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$parPage      = 20;
$offset       = ($page - 1) * $parPage;

$statutsLabels = [
    'tous'      => 'Tous',
    'en_attente'=> 'En attente',
    'en_cours'  => 'En cours',
    'resolu'    => 'Résolus',
];
$statutColors = [
    'en_attente' => '#f59e0b',
    'en_cours'   => '#3b82f6',
    'resolu'     => '#22c55e',
];

/* Compteurs par statut */
$compteurs = ['tous' => 0, 'en_attente' => 0, 'en_cours' => 0, 'resolu' => 0];
try {
    $rows = db()->query("SELECT statut, COUNT(*) as n FROM tickets_panne GROUP BY statut")->fetchAll();
    foreach ($rows as $r) {
        $compteurs[$r['statut']] = (int)$r['n'];
        $compteurs['tous'] += (int)$r['n'];
    }
} catch (Throwable $e) {}

/* Construction de la requête principale */
$where  = [];
$params = [];
if ($filtreStatut !== 'tous') { $where[] = 'statut = ?'; $params[] = $filtreStatut; }
if ($search !== '')           { $where[] = '(numero_ticket LIKE ? OR quartier LIKE ? OR description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$tickets = [];
$total   = 0;
try {
    $total   = (int)db()->prepare("SELECT COUNT(*) FROM tickets_panne $whereSQL")->execute($params) ? db()->prepare("SELECT COUNT(*) FROM tickets_panne $whereSQL") : 0;
    $stmtC   = db()->prepare("SELECT COUNT(*) FROM tickets_panne $whereSQL");
    $stmtC->execute($params);
    $total   = (int)$stmtC->fetchColumn();

    $stmtL   = db()->prepare("SELECT t.*, c.nom AS client_nom, c.telephone AS client_tel FROM tickets_panne t LEFT JOIN clients c ON c.id = t.client_id $whereSQL ORDER BY t.created_at DESC LIMIT $parPage OFFSET $offset");
    $stmtL->execute($params);
    $tickets = $stmtL->fetchAll();
} catch (Throwable $e) { $tickets = []; }

$totalPages = max(1, (int)ceil($total / $parPage));

/* Ticket sélectionné (détail) */
$detail = null;
if (!empty($_GET['id'])) {
    try {
        $stmt = db()->prepare("SELECT t.*, c.nom AS client_nom, c.email AS client_email, c.telephone AS client_tel, c.adresse AS client_adresse FROM tickets_panne t LEFT JOIN clients c ON c.id = t.client_id WHERE t.id = ?");
        $stmt->execute([(int)$_GET['id']]);
        $detail = $stmt->fetch() ?: null;
    } catch (Throwable $e) {}
}

$pageTitle = 'Signalements de panne';
require_once __DIR__ . '/inc_layout_top.php';
?>

<style>
.statut-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 100px;
    font-size: 0.78rem;
    font-weight: 600;
}
.statut-en_attente { background:#fef3c7; color:#92400e; }
.statut-en_cours   { background:#dbeafe; color:#1e40af; }
.statut-resolu     { background:#dcfce7; color:#166534; }

.filter-bar {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 20px;
}
.filter-count {
    background: rgba(255,255,255,.3);
    border-radius: 100px;
    font-size: .72rem;
    padding: 1px 6px;
    margin-left: 4px;
}
.ticket-photo {
    width: 90px;
    height: 70px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid var(--border);
    cursor: zoom-in;
}
.detail-panel {
    background: var(--white);
    border: 1px solid var(--border);
    border-left: 4px solid var(--blue-600);
    border-radius: var(--radius-md);
    padding: 24px;
    margin-bottom: 28px;
}
.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px 24px;
    margin: 16px 0;
}
.detail-row { display: flex; flex-direction: column; gap: 2px; }
.detail-label { font-size: .75rem; text-transform: uppercase; letter-spacing:.05em; color: var(--gray-400); font-weight: 600; }
.detail-value { font-size: .92rem; color: var(--text-main); }
.pagination { display: flex; gap: 6px; justify-content: center; margin-top: 20px; flex-wrap: wrap; }
.page-btn { padding: 6px 12px; border-radius: 6px; border: 1px solid var(--border); background: var(--white); cursor: pointer; font-size: .85rem; color: var(--text-main); }
.page-btn.active { background: var(--blue-700); color: #fff; border-color: var(--blue-700); }
.page-btn:hover:not(.active) { background: var(--gray-50); }
</style>

<!-- ============================================================ -->
<!-- DÉTAIL D'UN TICKET                                             -->
<!-- ============================================================ -->
<?php if ($detail): ?>
<div class="detail-panel">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div>
            <p class="eyebrow" style="margin:0;">Ticket #<?= e($detail['numero_ticket']) ?></p>
            <h2 style="margin:4px 0 0;"><?= e($detail['type_panne'] ?? 'Signalement de panne') ?></h2>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <span class="statut-badge statut-<?= e($detail['statut']) ?>"><?= e(str_replace('_',' ', $detail['statut'])) ?></span>
            <!-- Changement de statut rapide -->
            <form method="post" style="display:inline-flex;gap:6px;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="changer_statut">
                <input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
                <select name="statut" class="form-control" style="padding:5px 10px;font-size:.85rem;width:auto;">
                    <option value="en_attente" <?= $detail['statut']==='en_attente'?'selected':'' ?>>En attente</option>
                    <option value="en_cours"   <?= $detail['statut']==='en_cours'  ?'selected':'' ?>>En cours</option>
                    <option value="resolu"     <?= $detail['statut']==='resolu'    ?'selected':'' ?>>Résolu</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Mettre à jour</button>
            </form>
            <a href="<?= BASE_URL ?>/admin/signalements.php" class="btn btn-sm btn-ghost">← Fermer</a>
        </div>
    </div>

    <div class="detail-grid">
        <div class="detail-row">
            <span class="detail-label">Numéro ticket</span>
            <span class="detail-value" style="font-family:var(--font-data);"><?= e($detail['numero_ticket']) ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Date de signalement</span>
            <span class="detail-value"><?= date('d/m/Y à H:i', strtotime($detail['created_at'])) ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Quartier</span>
            <span class="detail-value"><?= e($detail['quartier'] ?? '—') ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Type de panne</span>
            <span class="detail-value"><?= e($detail['type_panne'] ?? '—') ?></span>
        </div>
        <?php if (!empty($detail['client_nom'])): ?>
        <div class="detail-row">
            <span class="detail-label">Client</span>
            <span class="detail-value"><?= e($detail['client_nom']) ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Téléphone</span>
            <span class="detail-value"><?= e($detail['client_tel'] ?? '—') ?></span>
        </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($detail['description'])): ?>
    <div style="margin-top:12px;">
        <span class="detail-label">Description</span>
        <p style="margin:6px 0 0;background:var(--gray-50);padding:12px;border-radius:var(--radius-sm);font-size:.9rem;">
            <?= nl2br(e($detail['description'])) ?>
        </p>
    </div>
    <?php endif; ?>

    <?php if (!empty($detail['photo'])): ?>
    <div style="margin-top:16px;">
        <span class="detail-label">Photo jointe</span><br>
        <a href="<?= BASE_URL . '/' . e($detail['photo']) ?>" target="_blank">
            <img src="<?= BASE_URL . '/' . e($detail['photo']) ?>" alt="Photo du signalement"
                 style="max-width:340px;max-height:240px;object-fit:cover;border-radius:var(--radius-md);margin-top:8px;border:1px solid var(--border);">
        </a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ============================================================ -->
<!-- FILTRES + RECHERCHE                                            -->
<!-- ============================================================ -->
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Signalements de panne
            <span style="font-size:.8rem;font-weight:400;color:var(--text-muted);margin-left:8px;"><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?></span>
        </h3>
    </div>

    <div class="filter-bar">
        <?php foreach ($statutsLabels as $sk => $sl): ?>
            <?php
            $qs = http_build_query(array_filter(['statut' => $sk === 'tous' ? '' : $sk, 'search' => $search]));
            $isActive = ($filtreStatut === $sk) || ($sk === 'tous' && $filtreStatut === 'tous');
            ?>
            <a href="?<?= $qs ?>" class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-ghost' ?>">
                <?= $sl ?>
                <span class="filter-count"><?= $compteurs[$sk] ?></span>
            </a>
        <?php endforeach; ?>

        <form method="get" style="display:flex;gap:6px;margin-left:auto;">
            <?php if ($filtreStatut !== 'tous'): ?>
                <input type="hidden" name="statut" value="<?= e($filtreStatut) ?>">
            <?php endif; ?>
            <input type="search" name="search" value="<?= e($search) ?>"
                   class="form-control" style="width:200px;padding:6px 10px;"
                   placeholder="Ticket, quartier…">
            <button type="submit" class="btn btn-sm btn-primary">🔍</button>
            <?php if ($search): ?>
                <a href="?<?= $filtreStatut !== 'tous' ? 'statut='.$filtreStatut : '' ?>" class="btn btn-sm btn-ghost">✕</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tableau -->
    <?php if (empty($tickets)): ?>
        <p style="color:var(--gray-400);padding:20px 0;">Aucun signalement trouvé.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Client</th>
                    <th>Quartier</th>
                    <th>Type</th>
                    <th>Photo</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td style="font-family:var(--font-data);font-size:.82rem;"><?= e($t['numero_ticket']) ?></td>
                    <td><?= e($t['client_nom'] ?? 'Anonyme') ?></td>
                    <td><?= e($t['quartier'] ?? '—') ?></td>
                    <td><?= e($t['type_panne'] ?? '—') ?></td>
                    <td>
                        <?php if (!empty($t['photo'])): ?>
                            <a href="<?= BASE_URL . '/' . e($t['photo']) ?>" target="_blank">
                                <img src="<?= BASE_URL . '/' . e($t['photo']) ?>" alt="" class="ticket-photo">
                            </a>
                        <?php else: ?>
                            <span style="color:var(--gray-400);font-size:.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="statut-badge statut-<?= e($t['statut']) ?>">
                            <?= e(str_replace('_',' ',$t['statut'])) ?>
                        </span>
                    </td>
                    <td style="font-size:.82rem;white-space:nowrap;"><?= date('d/m/Y', strtotime($t['created_at'])) ?></td>
                    <td>
                        <a href="?id=<?= (int)$t['id'] ?>&<?= http_build_query(array_filter(['statut'=>$filtreStatut==='tous'?'':$filtreStatut,'search'=>$search,'page'=>$page])) ?>"
                           class="btn btn-sm btn-ghost">Voir</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php
            $buildUrl = fn($p) => '?' . http_build_query(array_filter(['statut'=>$filtreStatut==='tous'?'':$filtreStatut,'search'=>$search,'page'=>$p]));
            if ($page > 1): ?><a href="<?= $buildUrl($page-1) ?>" class="page-btn">‹</a><?php endif; ?>
            <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
                <a href="<?= $buildUrl($i) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?><a href="<?= $buildUrl($page+1) ?>" class="page-btn">›</a><?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
