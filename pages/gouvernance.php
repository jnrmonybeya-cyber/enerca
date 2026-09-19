<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle       = "Gouvernance — ENERCA";
$pageDescription = "Organes de direction et membres de la gouvernance de l'ENERCA, entreprise nationale de l'électricité en République centrafricaine.";

$uploadBase = BASE_URL . '/assets/uploads/gouvernance/';

/* ---------- Membres depuis la base ---------- */
$membres = [];
try {
    $membres = db()->query(
        "SELECT * FROM gouvernance WHERE actif = 1 ORDER BY ordre ASC, id ASC"
    )->fetchAll();
} catch (Throwable $e) { $membres = []; }

/* Fallback si table vide */
if (empty($membres)) {
    $membres = [
        ['id'=>0,'nom'=>'Mony Beya Bienvenu','titre'=>'Directeur Général','photo'=>null,'biographie'=>''],
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero" style="padding-bottom:56px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div>
            <div class="hero-eyebrow"><span class="dot"></span> Direction générale</div>
            <h1 style="font-size:var(--step-3);">Gouvernance</h1>
            <p class="hero-lead">Les femmes et les hommes qui dirigent l'ENERCA et engagent l'entreprise dans sa mission de service public en République centrafricaine.</p>
        </div>
    </div>
</section>

<!-- ===== DÉFILEMENT VERTICAL ANIMÉ ===== -->
<section class="section" style="padding-top:0;">
    <div class="container">

        <?php if (count($membres) > 1): ?>
        <!-- Bande défilante verticale (hero scroll) -->
        <div class="gouv-ticker-wrap" aria-hidden="true">
            <div class="gouv-ticker" id="gouvTicker">
                <?php
                /* On duplique pour boucle infinie */
                $tous = array_merge($membres, $membres);
                foreach ($tous as $m): ?>
                <div class="gouv-ticker-item">
                    <span class="gouv-ticker-name"><?= e($m['nom']) ?></span>
                    <span class="gouv-ticker-sep">·</span>
                    <span class="gouv-ticker-title"><?= e($m['titre']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Titre section -->
        <div class="section-head center" style="margin-top:56px;" data-scroll>
            <p class="eyebrow">Organes de direction</p>
            <h2>L'équipe dirigeante</h2>
        </div>

        <!-- Carousel des membres -->
        <div class="carousel-wrapper" data-scroll>
            <button class="carousel-btn prev" id="prevBtn" aria-label="Précédent">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <div class="carousel-track-container">
                <div class="carousel-track" id="carouselTrack">
                    <?php foreach ($membres as $m):
                        $hasPhoto = !empty($m['photo']);
                        $initials = implode('', array_map(fn($w) => strtoupper(mb_substr($w,0,1)), explode(' ', $m['nom'])));
                        $initials = mb_substr($initials, 0, 2);
                    ?>
                    <div class="member-card">
                        <?php if ($hasPhoto): ?>
                            <img src="<?= $uploadBase . e($m['photo']) ?>"
                                 alt="Photo de <?= e($m['nom']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="member-card-initials"><?= e($initials) ?></div>
                        <?php endif; ?>
                        <h3 class="member-name"><?= e($m['nom']) ?></h3>
                        <p class="member-role"><?= e($m['titre']) ?></p>
                        <?php if (!empty($m['biographie'])): ?>
                        <p class="member-bio"><?= e($m['biographie']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="carousel-btn next" id="nextBtn" aria-label="Suivant">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>

    </div>
</section>

<!-- ===== CTA ===== -->
<section class="section section-dark" data-scroll>
    <div class="container" style="max-width:640px;text-align:center;">
        <h2>En savoir plus sur l'ENERCA</h2>
        <p>Découvrez la présentation institutionnelle, les missions et les valeurs de l'entreprise.</p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:20px;">
            <a href="<?= BASE_URL ?>/pages/enerca.php" class="btn btn-primary">Présentation</a>
            <a href="<?= BASE_URL ?>/pages/metiers.php" class="btn btn-outline">Nos métiers</a>
        </div>
    </div>
</section>

<!-- ===== STYLES ===== -->
<style>
/* ---- Bande défilante ---- */
.gouv-ticker-wrap {
    overflow: hidden;
    background: var(--blue-900);
    border-radius: var(--radius-md);
    padding: 0;
    margin-top: -28px; /* chevauchement légèr avec le hero */
    position: relative;
    z-index: 2;
}
.gouv-ticker {
    display: flex;
    flex-direction: column;
    animation: tickerScroll 18s linear infinite;
    will-change: transform;
}
.gouv-ticker:hover { animation-play-state: paused; }

@keyframes tickerScroll {
    0%   { transform: translateY(0); }
    100% { transform: translateY(-50%); }
}

.gouv-ticker-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 28px;
    border-bottom: 1px solid rgba(255,255,255,.07);
    white-space: nowrap;
    min-width: 0;
}
.gouv-ticker-name  { color: var(--white); font-weight: 600; font-size: .92rem; }
.gouv-ticker-sep   { color: var(--gold-500); font-size: 1.1rem; }
.gouv-ticker-title { color: var(--gold-400); font-size: .84rem; font-family: var(--font-data); }

/* ---- Carousel membres ---- */
.carousel-wrapper {
    position: relative;
    max-width: 1200px;
    margin: 40px auto 0;
    display: flex;
    align-items: center;
}

.carousel-track-container {
    overflow: hidden;
    width: 100%;
}

.carousel-track {
    display: flex;
    gap: 20px;
    transition: transform 0.5s ease-in-out;
}

.member-card {
    flex: 0 0 calc(25% - 15px);
    min-width: 220px;
    border-radius: var(--radius-lg, 12px);
    overflow: hidden;
    background: var(--blue-900, #0b2545);
    text-align: center;
    box-shadow: 0 4px 16px rgba(6,28,51,.14);
    transition: transform .25s ease, box-shadow .25s ease;
}
.member-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 36px rgba(6,28,51,.22);
}

.member-card img {
    width: 100%;
    height: 260px;
    object-fit: cover;
    object-position: top center;
    display: block;
    transition: transform .35s ease;
}
.member-card:hover img { transform: scale(1.04); }

.member-card-initials {
    width: 100%;
    height: 260px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: clamp(2.5rem, 6vw, 4rem);
    font-weight: 700;
    color: rgba(255,255,255,.25);
    font-family: var(--font-display, sans-serif);
    letter-spacing: .05em;
    line-height: 1;
    background: linear-gradient(135deg, var(--blue-900, #0b2545) 0%, #1a4a7a 100%);
}

.member-name {
    color: #fff;
    font-size: 1rem;
    margin: 15px 10px 5px;
}

.member-role {
    color: #f5a623;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: .06em;
    margin-bottom: 15px;
    padding: 0 10px;
}

.member-bio {
    color: rgba(255,255,255,.65);
    font-size: .78rem;
    line-height: 1.5;
    margin: 0 10px 15px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Boutons flèches */
.carousel-btn {
    background: #14a3a3;
    border: none;
    color: #fff;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    transition: background 0.3s, opacity 0.3s;
    z-index: 2;
}
.carousel-btn:hover { background: #0d8a8a; }
.carousel-btn.prev  { margin-right: 15px; }
.carousel-btn.next  { margin-left: 15px; }

/* Responsive carousel */
@media (max-width: 992px) {
    .member-card { flex: 0 0 calc(50% - 10px); }
}
@media (max-width: 576px) {
    .member-card { flex: 0 0 100%; }
}

/* [data-scroll] → .visible  défini globalement dans style.css */
</style>

<!-- ===== SCRIPT DÉFILEMENT + REVEAL + CAROUSEL ===== -->
<script>
(function () {
    /* Scroll reveal pour data-scroll */
    var els = document.querySelectorAll('[data-scroll]');
    if ('IntersectionObserver' in window && els.length) {
        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) {
                    e.target.classList.add('visible');
                    obs.unobserve(e.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
        els.forEach(function (el) { obs.observe(el); });
    } else {
        els.forEach(function (el) { el.classList.add('visible'); });
    }

    /* ---- Carousel ---- */
    var track   = document.getElementById('carouselTrack');
    var prevBtn = document.getElementById('prevBtn');
    var nextBtn = document.getElementById('nextBtn');
    if (!track || !prevBtn || !nextBtn) return;

    var cards = track.querySelectorAll('.member-card');
    if (!cards.length) return;

    var cardWidth = 0;
    var index = 0;

    function getVisibleCount() {
        if (window.innerWidth <= 576) return 1;
        if (window.innerWidth <= 992) return 2;
        return 4;
    }

    function maxIndex() {
        return Math.max(cards.length - getVisibleCount(), 0);
    }

    function updateCardWidth() {
        cardWidth = cards[0].getBoundingClientRect().width + 20; // largeur + gap
    }

    function goTo(i) {
        index = Math.min(Math.max(i, 0), maxIndex());
        track.style.transform = 'translateX(-' + (index * cardWidth) + 'px)';
        updateButtons();
    }

    function updateButtons() {
        prevBtn.disabled = index === 0;
        nextBtn.disabled = index === maxIndex();
        prevBtn.style.opacity = prevBtn.disabled ? '0.4' : '1';
        nextBtn.style.opacity = nextBtn.disabled ? '0.4' : '1';
    }

    prevBtn.addEventListener('click', function () { goTo(index - 1); });
    nextBtn.addEventListener('click', function () { goTo(index + 1); });

    window.addEventListener('resize', function () {
        updateCardWidth();
        goTo(Math.min(index, maxIndex()));
    });

    /* Init après rendu */
    setTimeout(function () {
        updateCardWidth();
        updateButtons();
    }, 50);
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
