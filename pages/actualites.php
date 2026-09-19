<?php
require_once __DIR__ . '/../config/bootstrap.php';

$categories   = ['Projets', 'Production', 'Clients', 'Partenariats', 'Evenements', 'Institutionnel'];
$slugArticle  = $_GET['article'] ?? null;
$uploadActus  = BASE_URL . '/assets/uploads/actualites/';

/* ================= VUE ARTICLE UNIQUE ================= */
if ($slugArticle) {
    $article = null;
    try {
        $stmt = db()->prepare("SELECT * FROM actualites WHERE slug = ? AND publie = 1 LIMIT 1");
        $stmt->execute([$slugArticle]);
        $article = $stmt->fetch();
    } catch (Throwable $e) { $article = null; }

    $pageTitle = $article ? e($article['titre']) . ' — ENERCA' : 'Article introuvable — ENERCA';
    require_once __DIR__ . '/../includes/header.php';
    ?>

    <section class="section">
        <div class="container" style="max-width:800px;">
            <a href="<?= BASE_URL ?>/pages/actualites.php" class="btn btn-sm btn-ghost"
               style="margin-bottom:24px;">← Toutes les actualités</a>

            <?php if ($article): ?>

                <?php if (!empty($article['image_principale'])): ?>
                <div style="margin-bottom:28px;border-radius:var(--radius-lg);overflow:hidden;aspect-ratio:16/7;">
                    <img src="<?= $uploadActus . e($article['image_principale']) ?>"
                         alt="<?= e($article['titre']) ?>"
                         style="width:100%;height:100%;object-fit:cover;display:block;">
                </div>
                <?php endif; ?>

                <div class="actu-article-meta" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px;">
                    <span class="tag"><?= e($article['categorie']) ?></span>
                    <?php if ($article['date_publication']): ?>
                    <time datetime="<?= e($article['date_publication']) ?>"
                          style="font-family:var(--font-data);font-size:.82rem;color:var(--text-muted);">
                        <?= date('d/m/Y', strtotime($article['date_publication'])) ?>
                    </time>
                    <?php endif; ?>
                </div>

                <h1 style="margin-bottom:20px;"><?= e($article['titre']) ?></h1>

                <?php if (!empty($article['resume'])): ?>
                <p style="font-size:1.1rem;color:var(--gray-600);border-left:3px solid var(--gold-500);
                           padding-left:16px;margin-bottom:24px;font-style:italic;line-height:1.6;">
                    <?= e($article['resume']) ?>
                </p>
                <?php endif; ?>

                <div class="article-body" style="line-height:1.85;font-size:1.02rem;color:var(--text-main);">
                    <?= nl2br(e($article['contenu'] ?? $article['resume'] ?? '')) ?>
                </div>

                <div style="margin-top:40px;padding-top:24px;border-top:1px solid var(--border);">
                    <a href="<?= BASE_URL ?>/pages/actualites.php" class="btn btn-ghost">← Retour aux actualités</a>
                </div>

            <?php else: ?>
                <div class="alert alert-info">Cet article n'a pas été trouvé ou n'est pas encore publié.</div>
            <?php endif; ?>
        </div>
    </section>

    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

/* ================= LISTE DES ARTICLES ================= */
$pageTitle       = "Actualités — ENERCA";
$pageDescription = "Toutes les actualités de l'ENERCA : projets, production, clients, partenariats, événements et vie institutionnelle.";

$categorieFiltre = $_GET['categorie'] ?? '';
$recherche       = trim($_GET['q'] ?? '');
$page            = max(1, (int)($_GET['page'] ?? 1));
$parPage         = 9;

$articles     = [];
$total        = 0;
$articlePhare = null; // mise en avant de la dernière actu

try {
    $where  = ['publie = 1'];
    $params = [];
    if ($categorieFiltre && in_array($categorieFiltre, $categories, true)) {
        $where[]  = 'categorie = ?';
        $params[] = $categorieFiltre;
    }
    if ($recherche !== '') {
        $where[]  = '(titre LIKE ? OR resume LIKE ?)';
        $params[] = "%$recherche%";
        $params[] = "%$recherche%";
    }
    $whereSql = implode(' AND ', $where);

    // Article phare (seul sur la première page sans filtre)
    if ($page === 1 && !$categorieFiltre && !$recherche) {
        $stmt = db()->prepare(
            "SELECT * FROM actualites WHERE publie = 1 ORDER BY date_publication DESC LIMIT 1"
        );
        $stmt->execute();
        $articlePhare = $stmt->fetch() ?: null;
    }

    $countStmt = db()->prepare("SELECT COUNT(*) FROM actualites WHERE $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $offset = ($page - 1) * $parPage;
    // Exclure l'article phare des cartes pour éviter le doublon
    $excluId = ($articlePhare && $page === 1 && !$categorieFiltre && !$recherche)
               ? (int)$articlePhare['id'] : 0;
    $exclSql = $excluId ? " AND id != $excluId" : '';

    $stmt = db()->prepare(
        "SELECT * FROM actualites WHERE $whereSql $exclSql ORDER BY date_publication DESC LIMIT $parPage OFFSET $offset"
    );
    $stmt->execute($params);
    $articles = $stmt->fetchAll();
} catch (Throwable $e) {
    $articles = [];
    $total    = 0;
}
$totalPages = max(1, (int)ceil(($total - ($articlePhare ? 1 : 0)) / $parPage));

require_once __DIR__ . '/../includes/header.php';
?>

<!-- HERO -->
<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Vie de l'entreprise</div>
        <h1 style="font-size:var(--step-3);">Actualités</h1>
        <p class="hero-lead">Projets, production, partenariats et vie institutionnelle de l'ENERCA.</p>
    </div>
</section>

<section class="section">
    <div class="container">

        <!-- ---- Filtres ---- -->
        <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:32px;">
            <input type="search" name="q" class="form-control" style="max-width:300px;"
                   placeholder="Rechercher…" value="<?= e($recherche) ?>">
            <select name="categorie" class="form-control" style="max-width:220px;"
                    onchange="this.form.submit()">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $categorieFiltre === $cat ? 'selected' : '' ?>>
                        <?= e($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <?php if ($categorieFiltre || $recherche): ?>
                <a href="<?= BASE_URL ?>/pages/actualites.php" class="btn btn-ghost">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <!-- ---- Article phare ---- -->
        <?php if ($articlePhare): ?>
        <article class="actu-phare hover-lift"
                 onclick="window.location='<?= BASE_URL ?>/pages/actualites.php?article=<?= e($articlePhare['slug']) ?>';"
                 style="cursor:pointer;margin-bottom:40px;">
            <?php if (!empty($articlePhare['image_principale'])): ?>
            <div class="actu-phare-img">
                <img src="<?= $uploadActus . e($articlePhare['image_principale']) ?>"
                     alt="<?= e($articlePhare['titre']) ?>" loading="lazy">
            </div>
            <?php endif; ?>
            <div class="actu-phare-body">
                <div class="actu-card-meta">
                    <span class="tag"><?= e($articlePhare['categorie']) ?></span>
                    <?php if ($articlePhare['date_publication']): ?>
                    <time datetime="<?= e($articlePhare['date_publication']) ?>" class="actu-date">
                        <?= date('d/m/Y', strtotime($articlePhare['date_publication'])) ?>
                    </time>
                    <?php endif; ?>
                    <span class="badge badge-service" style="font-size:.7rem;">À la une</span>
                </div>
                <h2><?= e($articlePhare['titre']) ?></h2>
                <p><?= e($articlePhare['resume']) ?></p>
                <a href="<?= BASE_URL ?>/pages/actualites.php?article=<?= e($articlePhare['slug']) ?>"
                   class="btn btn-primary btn-sm" onclick="event.stopPropagation();">
                    Lire l'article →
                </a>
            </div>
        </article>
        <?php endif; ?>

        <!-- ---- Grille cartes ---- -->
        <?php if (empty($articles) && !$articlePhare): ?>
            <div class="alert alert-info">Aucune actualité ne correspond à votre recherche.</div>
        <?php elseif (!empty($articles)): ?>
        <div class="grid grid-3">
            <?php foreach ($articles as $a):
                $hasImg = !empty($a['image_principale']); ?>
            <article class="card actu-card hover-lift">
                <?php if ($hasImg): ?>
                <div class="actu-card-img">
                    <img src="<?= $uploadActus . e($a['image_principale']) ?>"
                         alt="<?= e($a['titre']) ?>" loading="lazy">
                </div>
                <?php endif; ?>
                <div class="actu-card-body">
                    <div class="actu-card-meta">
                        <span class="tag"><?= e($a['categorie']) ?></span>
                        <?php if ($a['date_publication']): ?>
                        <time datetime="<?= e($a['date_publication']) ?>" class="actu-date">
                            <?= date('d/m/Y', strtotime($a['date_publication'])) ?>
                        </time>
                        <?php endif; ?>
                    </div>
                    <h3><?= e($a['titre']) ?></h3>
                    <p class="actu-resume"><?= e($a['resume']) ?></p>
                    <a href="?article=<?= e($a['slug']) ?>" class="btn btn-sm btn-ghost">
                        Lire l'article →
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav aria-label="Pagination" style="display:flex;justify-content:center;gap:8px;margin-top:40px;flex-wrap:wrap;">
            <?php if ($page > 1): ?>
                <a class="btn btn-ghost btn-sm"
                   href="?page=<?= $page-1 ?>&categorie=<?= e($categorieFiltre) ?>&q=<?= e($recherche) ?>">← Précédent</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-ghost' ?>"
                   href="?page=<?= $i ?>&categorie=<?= e($categorieFiltre) ?>&q=<?= e($recherche) ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-ghost btn-sm"
                   href="?page=<?= $page+1 ?>&categorie=<?= e($categorieFiltre) ?>&q=<?= e($recherche) ?>">Suivant →</a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
        <?php endif; ?>

    </div>
</section>

<style>
/* --- Carte actu --- */
.actu-card          { padding:0; overflow:hidden; }
.actu-card-img      { aspect-ratio:16/9; overflow:hidden; background:var(--gray-100); }
.actu-card-img img  { width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s; }
.actu-card:hover .actu-card-img img { transform:scale(1.04); }
.actu-card-body     { padding:clamp(14px,2.5vw,20px);display:flex;flex-direction:column;gap:8px; }
.actu-card-meta     { display:flex;align-items:center;gap:8px;flex-wrap:wrap; }
.actu-date          { font-size:.78rem;color:var(--text-muted);font-family:var(--font-data); }
.actu-resume        { margin:0;font-size:.88rem;color:var(--text-muted);line-height:1.5;
                       display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden; }

/* --- Article phare --- */
.actu-phare {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    background: var(--white);
    box-shadow: 0 2px 12px rgba(6,28,51,.07);
}
.actu-phare-img     { overflow:hidden; min-height:280px; }
.actu-phare-img img { width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s; }
.actu-phare:hover .actu-phare-img img { transform:scale(1.04); }
.actu-phare-body    { padding:clamp(24px,4vw,40px);display:flex;flex-direction:column;gap:12px;justify-content:center; }
.actu-phare-body h2 { margin:0; }
.actu-phare-body p  { color:var(--text-muted);line-height:1.6;margin:0; }

@media (max-width:640px) {
    .actu-phare { grid-template-columns:1fr; }
    .actu-phare-img { min-height:200px; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
