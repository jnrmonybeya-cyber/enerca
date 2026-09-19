<?php
require_once __DIR__ . '/config/bootstrap.php';

$pageTitle       = "ENERCA — L'énergie qui construit la République centrafricaine";
$pageDescription = "Site officiel de l'ENERCA : production hydroélectrique, solaire et thermique, transport et distribution de l'électricité en République centrafricaine.";

/* ---------- Chiffres clés dynamiques ---------- */
$statistiques = [];
try {
    $statistiques = db()->query(
        "SELECT libelle, valeur, unite, icone, description
           FROM statistiques
          WHERE actif = 1
          ORDER BY ordre ASC LIMIT 6"
    )->fetchAll();
} catch (Throwable $e) { $statistiques = []; }

/* ---------- Dernières actualités (3) ---------- */
$dernieresActus = [];
try {
    $dernieresActus = db()->query(
        "SELECT titre, slug, categorie, resume, image_principale, date_publication
           FROM actualites
          WHERE publie = 1
          ORDER BY date_publication DESC LIMIT 3"
    )->fetchAll();
} catch (Throwable $e) { $dernieresActus = []; }

/* ---------- Métiers (4 premiers) ---------- */
$metiers = [];
try {
    $metiers = db()->query(
        "SELECT slug, titre, icone, accroche
           FROM metiers
          WHERE actif = 1
          ORDER BY ordre ASC LIMIT 4"
    )->fetchAll();
} catch (Throwable $e) { $metiers = []; }

$uploadActus = BASE_URL . '/assets/uploads/actualites/';

require_once __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero">
    <svg class="hero-grid-lines" viewBox="0 0 1200 500" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,420 C200,380 300,460 500,400 S800,340 1200,390" stroke="#1f6bcf" stroke-width="1.5" fill="none" opacity="0.35"/>
        <path d="M0,120 C250,60 450,160 700,90 S1000,40 1200,110" stroke="#f2a900" stroke-width="1.5" fill="none" opacity="0.25"/>
    </svg>

    <div class="hero-inner">
        <div>
            <div class="hero-eyebrow"><span class="dot"></span> Production · Transport · Distribution</div>
            <h1>ENERCA<br><span class="accent">L'énergie qui construit</span><br>la République centrafricaine</h1>
            <p class="hero-subtitle">Production • Transport • Distribution</p>
            <p class="hero-lead">Depuis 1967, l'ENERCA relie les centrales du pays — Boali, Sakaï, Danzi et Bangui — aux foyers, commerces et administrations de la République centrafricaine.</p>
            <div class="hero-actions">
                <a href="<?= BASE_URL ?>/pages/enerca.php" class="btn btn-primary">Découvrir l'ENERCA</a>
                <a href="<?= BASE_URL ?>/pages/infrastructures.php" class="btn btn-outline">Nos infrastructures</a>
            </div>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <svg viewBox="0 0 420 420" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path class="circuit-path" d="M40,340 L120,340 L120,220 L210,220 L210,120 L340,120" stroke="#f2a900" stroke-width="2.5"/>
                <path class="circuit-path delay-1" d="M40,220 L90,220 L90,80 L210,80" stroke="#7fb2e8" stroke-width="2"/>
                <path class="circuit-path delay-2" d="M120,340 L280,340 L280,260 L380,260" stroke="#7fb2e8" stroke-width="2"/>
                <circle class="circuit-node" cx="40" cy="340" r="4" fill="#f2a900"/>
                <circle class="circuit-node" cx="120" cy="220" r="4" fill="#ffffff"/>
                <circle class="circuit-node" cx="210" cy="120" r="4" fill="#f2a900"/>
                <circle class="circuit-node" cx="340" cy="120" r="5" fill="#f2a900"/>
                <circle class="circuit-node" cx="280" cy="260" r="4" fill="#ffffff"/>
                <circle class="circuit-node" cx="380" cy="260" r="5" fill="#f2a900"/>
                <text x="330" y="105" fill="#bcd0e4" font-size="11" font-family="JetBrains Mono, monospace">SAKAÏ</text>
                <text x="360" y="250" fill="#bcd0e4" font-size="11" font-family="JetBrains Mono, monospace">DANZI</text>
                <text x="20"  y="360" fill="#bcd0e4" font-size="11" font-family="JetBrains Mono, monospace">BOALI</text>
            </svg>
        </div>
    </div>
</section>

<!-- ================= CHIFFRES CLÉS DYNAMIQUES ================= -->
<?php if (!empty($statistiques)): ?>
<section class="section section-stats" style="padding:56px 0;">
    <div class="container">
        <div class="section-head center" style="margin-bottom:40px;">
            <p class="eyebrow">L'ENERCA en chiffres</p>
            <h2>Nos indicateurs clés</h2>
        </div>
        <div class="stats-grid">
            <?php foreach ($statistiques as $stat): ?>
            <div class="stat-card">
                <div class="stat-card-icon"><?= e($stat['icone']) ?></div>
                <div class="stat-card-value">
                    <span class="count-up" data-count-to="<?= e(preg_replace('/[^0-9.]/', '', $stat['valeur'])) ?>"><?= e($stat['valeur']) ?></span>
                    <?php if ($stat['unite']): ?>
                        <span class="stat-card-unit"><?= e($stat['unite']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="stat-card-label"><?= e($stat['libelle']) ?></div>
                <?php if ($stat['description']): ?>
                    <div class="stat-card-desc"><?= e($stat['description']) ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <p style="font-size:.78rem;color:var(--gray-400);text-align:center;margin-top:20px;">
            Données à valider auprès de l'ENERCA avant publication officielle.
        </p>
    </div>
</section>
<?php endif; ?>

<!-- ================= QUI SOMMES-NOUS ================= -->
<section class="section">
    <div class="container">
        <div class="grid grid-2" style="align-items:center;gap:56px;">
            <div>
                <p class="eyebrow">Qui sommes-nous ?</p>
                <h2>L'entreprise nationale de l'électricité</h2>
                <p>L'ENERCA — Énergie Centrafricaine — est l'entreprise qui intervient historiquement dans la production, le transport, la distribution et la commercialisation de l'électricité sur l'ensemble du territoire centrafricain.</p>
                <p>De l'hydroélectricité de Boali aux nouvelles centrales solaires de Sakaï et Danzi, l'ENERCA accompagne la modernisation du secteur électrique et l'amélioration de l'accès à l'électricité pour les ménages, les commerces et les administrations.</p>
                <a href="<?= BASE_URL ?>/pages/enerca.php" class="btn btn-ghost">Découvrir l'ENERCA</a>
            </div>
            <div class="grid grid-2" style="gap:16px;">
                <?php if (!empty($metiers)):
                    foreach ($metiers as $m): ?>
                    <div class="card">
                        <div class="card-icon"><?= e($m['icone']) ?></div>
                        <h3><?= e($m['titre']) ?></h3>
                        <p><?= e($m['accroche']) ?></p>
                    </div>
                <?php endforeach; else: ?>
                    <div class="card"><div class="card-icon">P</div><h3>Production</h3><p>Hydroélectricité, solaire et thermique.</p></div>
                    <div class="card"><div class="card-icon">T</div><h3>Transport</h3><p>Des centrales vers les zones de consommation.</p></div>
                    <div class="card"><div class="card-icon">D</div><h3>Distribution</h3><p>Ménages, commerces, entreprises, administrations.</p></div>
                    <div class="card"><div class="card-icon">C</div><h3>Commercialisation</h3><p>Abonnements, facturation, prépaiement.</p></div>
                <?php endif; ?>
            </div>
        </div>
        <div style="margin-top:28px;">
            <a href="<?= BASE_URL ?>/pages/metiers.php" class="btn btn-ghost">Tous nos métiers →</a>
        </div>
    </div>
</section>

<!-- ================= INFRASTRUCTURES EN AVANT ================= -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Nos infrastructures</p>
            <h2>De Boali à Sakaï, l'énergie du pays</h2>
        </div>
        <div class="grid grid-3">
            <div class="card hover-lift">
                <span class="badge badge-service">En service</span>
                <h3 style="margin-top:12px;">Boali</h3>
                <p>Complexe hydroélectrique historique — Boali I, II et II Bis.</p>
                <a href="<?= BASE_URL ?>/pages/infrastructures.php" class="btn btn-sm btn-ghost">Voir la fiche</a>
            </div>
            <div class="card hover-lift">
                <span class="badge badge-service">En service</span>
                <h3 style="margin-top:12px;">Sakaï 1 &amp; Danzi</h3>
                <p>Centrales solaires — 15 MWc à Sakaï 1, 25 MWc et stockage à Danzi.</p>
                <a href="<?= BASE_URL ?>/pages/infrastructures.php" class="btn btn-sm btn-ghost">Voir la fiche</a>
            </div>
            <div class="card hover-lift">
                <span class="badge badge-construction">En développement</span>
                <h3 style="margin-top:12px;">Sakaï 2</h3>
                <p>Projet solaire majeur — objectif annoncé de 60 MW.</p>
                <a href="<?= BASE_URL ?>/pages/projets.php" class="btn btn-sm btn-ghost">Voir le projet</a>
            </div>
        </div>
    </div>
</section>

<!-- ================= HISTOIRE (accroche) ================= -->
<section class="section section-dark">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow" style="color:var(--gold-400)">Depuis 1967</p>
            <h2>Une histoire de l'électricité en Centrafrique</h2>
            <p>Des premiers développements de l'électricité à Bangui dans les années 1940 à la création de l'ENERCA en 1967, jusqu'aux centrales solaires de Sakaï et Danzi — explorez l'histoire complète du secteur électrique centrafricain.</p>
            <a href="<?= BASE_URL ?>/pages/histoire.php" class="btn btn-primary">Explorer la timeline</a>
        </div>
        <div style="border-left:3px solid rgba(255,255,255,.15);padding-left:24px;">
            <p style="font-family:var(--font-data);color:var(--gold-400);margin-bottom:4px;">25 OCTOBRE 1967</p>
            <h3 style="color:#fff;">Création de l'ENERCA</h3>
            <p style="color:#b9c8d8;">Le point de départ d'une entreprise nationale dédiée à l'énergie du pays.</p>
        </div>
    </div>
</section>

<!-- ================= ACTUALITÉS ================= -->
<section class="section">
    <div class="container">
        <div class="section-head" style="display:flex;justify-content:space-between;align-items:flex-end;max-width:none;">
            <div>
                <p class="eyebrow">Actualités</p>
                <h2 style="margin-bottom:0;">Ce qui se passe à l'ENERCA</h2>
            </div>
            <a href="<?= BASE_URL ?>/pages/actualites.php" class="btn btn-ghost">Toutes les actualités</a>
        </div>

        <div class="grid grid-3">
            <?php if (empty($dernieresActus)): ?>
                <div class="card"><p>Les actualités seront publiées ici dès leur mise en ligne par l'ENERCA.</p></div>
            <?php else: foreach ($dernieresActus as $actu):
                $hasImg = !empty($actu['image_principale']); ?>
                <article class="card actu-card hover-lift">
                    <?php if ($hasImg): ?>
                    <div class="actu-card-img">
                        <img src="<?= $uploadActus . e($actu['image_principale']) ?>"
                             alt="<?= e($actu['titre']) ?>" loading="lazy">
                    </div>
                    <?php endif; ?>
                    <div class="actu-card-body">
                        <div class="actu-card-meta">
                            <span class="tag"><?= e($actu['categorie']) ?></span>
                            <?php if ($actu['date_publication']): ?>
                            <time datetime="<?= e($actu['date_publication']) ?>" class="actu-date">
                                <?= date('d/m/Y', strtotime($actu['date_publication'])) ?>
                            </time>
                            <?php endif; ?>
                        </div>
                        <h3><?= e($actu['titre']) ?></h3>
                        <p class="actu-resume"><?= e($actu['resume']) ?></p>
                        <a href="<?= BASE_URL ?>/pages/actualites.php?article=<?= e($actu['slug']) ?>"
                           class="btn btn-sm btn-ghost">Lire l'article →</a>
                    </div>
                </article>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>

<!-- ================= CTA BRANCHEMENT ================= -->
<section class="section section-alt">
    <div class="container" style="max-width:560px;text-align:center;">
        <div class="card" style="border-top-color:#16a34a">
            <h3>Demande de branchement</h3>
            <p>Soumettez votre demande de nouveau raccordement ou d'extension en ligne.</p>
            <a href="<?= BASE_URL ?>/pages/branchement.php" class="btn btn-ghost btn-sm">Découvrir les types de branchement</a>
        </div>
    </div>
</section>

<style>
/* --- Chiffres clés --- */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 24px;
}
.stat-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: clamp(20px, 3vw, 32px) clamp(16px, 2vw, 24px);
    text-align: center;
    box-shadow: 0 2px 12px rgba(6,28,51,.06);
    transition: transform .2s, box-shadow .2s;
}
.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 28px rgba(6,28,51,.12);
}
.stat-card-icon  { font-size: 2rem; margin-bottom: 10px; line-height: 1; }
.stat-card-value {
    font-family: var(--font-data);
    font-size: clamp(1.8rem, 1.2rem + 2vw, 2.8rem);
    font-weight: 700;
    color: var(--blue-800);
    line-height: 1;
    display: flex;
    align-items: baseline;
    justify-content: center;
    gap: 4px;
}
.stat-card-unit  { font-size: .55em; color: var(--gold-500); font-weight: 700; }
.stat-card-label { font-weight: 600; font-size: .9rem; color: var(--blue-700); margin-top: 8px; }
.stat-card-desc  { font-size: .78rem; color: var(--text-muted); margin-top: 4px; line-height: 1.4; }

/* --- Cartes actualités avec image --- */
.actu-card { padding: 0; overflow: hidden; }
.actu-card-img { aspect-ratio: 16/9; overflow: hidden; }
.actu-card-img img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .3s; }
.actu-card:hover .actu-card-img img { transform: scale(1.04); }
.actu-card-body { padding: clamp(14px, 2.5vw, 20px); display: flex; flex-direction: column; gap: 8px; }
.actu-card-meta { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.actu-date      { font-size: .78rem; color: var(--text-muted); font-family: var(--font-data); }
.actu-resume    { margin: 0; font-size: .88rem; color: var(--text-muted); line-height: 1.5;
                  display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
