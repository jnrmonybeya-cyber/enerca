<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "Partenaires — ENERCA";
$pageDescription = "Les partenaires internationaux de l'ENERCA : Chine, Fonds saoudien, Banque mondiale, BAD, AFD, Émirats arabes unis.";

$partenaires = [];
try {
    $partenaires = db()->query("SELECT * FROM partenaires ORDER BY nom ASC")->fetchAll();
} catch (Throwable $e) {
    $partenaires = [];
}

/* Données de référence si la base est vide */
$refPartenaires = [
    ['id' => 0, 'drapeau' => '🇨🇳', 'nom' => 'République populaire de Chine',           'pays' => 'Chine',           'logo' => null, 'domaine_cooperation' => 'Coopération énergétique',         'description_impact' => 'Financement et réalisation de la centrale solaire Sakaï 1 (15 MWc), dans le cadre de la coopération sino-centrafricaine.', 'site_web' => null],
    ['id' => 0, 'drapeau' => '🇸🇦', 'nom' => 'Fonds saoudien pour le développement',    'pays' => 'Arabie saoudite', 'logo' => null, 'domaine_cooperation' => 'Financement d\'infrastructures', 'description_impact' => 'Appui financier à la centrale thermique de Bangui et à d\'autres projets d\'accès à l\'électricité.', 'site_web' => null],
    ['id' => 0, 'drapeau' => '🌍', 'nom' => 'Banque mondiale',                            'pays' => 'International',   'logo' => null, 'domaine_cooperation' => 'Financement multilatéral',        'description_impact' => 'Soutien aux projets PURACEL, PARSE, Danzi et à la modernisation des réseaux électriques pour améliorer l\'accès à l\'électricité.', 'site_web' => null],
    ['id' => 0, 'drapeau' => '🌍', 'nom' => 'Banque africaine de développement',          'pays' => 'International',   'logo' => null, 'domaine_cooperation' => 'Développement régional',           'description_impact' => 'Financement de la réhabilitation des centrales de Boali, des réseaux de distribution et des projets d\'interconnexion régionale.', 'site_web' => null],
    ['id' => 0, 'drapeau' => '🇫🇷', 'nom' => 'Agence Française de Développement (AFD)', 'pays' => 'France',          'logo' => null, 'domaine_cooperation' => 'Coopération au développement',   'description_impact' => 'Appui technique et financier au secteur électrique centrafricain pour renforcer les capacités de l\'ENERCA.', 'site_web' => null],
    ['id' => 0, 'drapeau' => '🇦🇪', 'nom' => 'Émirats arabes unis',                     'pays' => 'Émirats arabes unis', 'logo' => null, 'domaine_cooperation' => 'Partenariat énergétique',    'description_impact' => 'Partenariat stratégique autour du projet solaire Sakaï 2, avec un objectif de 60 MW de capacité installée.', 'site_web' => null],
];

$liste = !empty($partenaires) ? $partenaires : $refPartenaires;

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ============================================================ -->
<!-- HERO                                                           -->
<!-- ============================================================ -->
<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Coopération internationale</div>
        <h1 style="font-size:var(--step-3);">Nos partenaires</h1>
        <p class="hero-lead">L'ENERCA s'appuie sur des partenariats internationaux pour financer et développer les infrastructures électriques de la République centrafricaine.</p>
    </div>
</section>

<!-- ============================================================ -->
<!-- CHIFFRES CLÉS DE LA COOPÉRATION                               -->
<!-- ============================================================ -->
<section class="section section-alt" style="padding:32px 0;">
    <div class="container">
        <div class="grid grid-4" style="text-align:center;">
            <div class="dash-card"><span class="kpi"><?= count($liste) ?><span class="unit"></span></span><div class="label">Partenaires actifs</div></div>
            <div class="dash-card"><span class="kpi">6<span class="unit"></span></span><div class="label">Pays représentés</div></div>
            <div class="dash-card"><span class="kpi">+40<span class="unit">MW</span></span><div class="label">Capacité cofinancée</div></div>
            <div class="dash-card"><span class="kpi">55<span class="unit">ans</span></span><div class="label">D'histoire commune</div></div>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!-- GRILLE DES PARTENAIRES                                         -->
<!-- ============================================================ -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Nos partenaires</p>
            <h2>Des engagements concrets pour l'énergie</h2>
        </div>

        <div class="partenaires-grid">
            <?php foreach ($liste as $p):
                $slugId = 'p-' . ($p['id'] ?: preg_replace('/[^a-z0-9]/i', '-', strtolower($p['nom'])));
                $hasImpact = !empty($p['description_impact']);
            ?>
                <article class="partenaire-card <?= $hasImpact ? 'has-impact' : '' ?>"
                         id="<?= e($slugId) ?>">

                    <!-- En-tête : logo ou drapeau -->
                    <div class="partenaire-card-head">
                        <?php if (!empty($p['logo'])): ?>
                            <div class="partenaire-logo-wrap">
                                <img src="<?= BASE_URL . '/' . e($p['logo']) ?>"
                                     alt="Logo <?= e($p['nom']) ?>"
                                     loading="lazy">
                            </div>
                        <?php else: ?>
                            <div class="partenaire-drapeau"><?= $p['drapeau'] ?? '🌍' ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Corps -->
                    <div class="partenaire-card-body">
                        <h3 class="partenaire-nom"><?= e($p['nom']) ?></h3>

                        <?php if (!empty($p['pays'])): ?>
                            <span class="tag partenaire-pays">
                                <?= !empty($p['drapeau']) && !empty($p['logo']) ? $p['drapeau'] . ' ' : '' ?>
                                <?= e($p['pays']) ?>
                            </span>
                        <?php endif; ?>

                        <?php if (!empty($p['domaine_cooperation'])): ?>
                            <p class="partenaire-domaine"><?= e($p['domaine_cooperation']) ?></p>
                        <?php endif; ?>

                        <?php if ($hasImpact): ?>
                            <!-- Bloc impact : masqué par défaut, révélé au clic -->
                            <div class="partenaire-impact" id="impact-<?= e($slugId) ?>" hidden>
                                <div class="impact-inner">
                                    <p class="eyebrow" style="margin-bottom:6px;">Impact du partenariat</p>
                                    <p><?= nl2br(e($p['description_impact'])) ?></p>
                                </div>
                            </div>
                            <button class="btn btn-sm btn-ghost partenaire-toggle"
                                    data-target="impact-<?= e($slugId) ?>"
                                    aria-expanded="false"
                                    aria-controls="impact-<?= e($slugId) ?>">
                                Voir l'impact ↓
                            </button>
                        <?php endif; ?>

                        <?php if (!empty($p['site_web'])): ?>
                            <a href="<?= e($p['site_web']) ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-ghost" style="margin-top:8px;">
                                🌐 Site officiel
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!-- APPEL À ACTION                                                 -->
<!-- ============================================================ -->
<section class="section section-alt">
    <div class="container" style="text-align:center;max-width:640px;margin:0 auto;">
        <p class="eyebrow">Rejoindre notre réseau</p>
        <h2>Vous souhaitez devenir partenaire de l'ENERCA ?</h2>
        <p style="color:var(--text-muted);margin:16px 0 28px;">
            L'ENERCA est ouverte à toute forme de partenariat visant à améliorer l'accès à l'électricité en République centrafricaine.
        </p>
        <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-primary">Nous contacter</a>
    </div>
</section>

<!-- ============================================================ -->
<!-- STYLES                                                         -->
<!-- ============================================================ -->
<style>
/* ----- Grille partenaires ----- */
.partenaires-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 24px;
}

/* ----- Carte partenaire ----- */
.partenaire-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: box-shadow 0.2s ease, transform 0.2s ease;
    box-shadow: var(--shadow-sm);
}
.partenaire-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-3px);
}
.partenaire-card.has-impact {
    border-top: 3px solid var(--gold-500);
}

/* ----- En-tête carte ----- */
.partenaire-card-head {
    background: var(--gray-50);
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 20px;
    min-height: 110px;
}
.partenaire-logo-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
}
.partenaire-logo-wrap img {
    max-height: 70px;
    max-width: 200px;
    object-fit: contain;
    display: block;
}
.partenaire-drapeau {
    font-size: 3.5rem;
    line-height: 1;
}

/* ----- Corps carte ----- */
.partenaire-card-body {
    padding: 20px;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.partenaire-nom {
    font-size: 1rem;
    font-weight: 700;
    color: var(--blue-800);
    margin: 0;
    line-height: 1.3;
}
.partenaire-pays {
    align-self: flex-start;
}
.partenaire-domaine {
    font-size: 0.88rem;
    color: var(--text-muted);
    margin: 0;
    font-style: italic;
}

/* ----- Bloc impact ----- */
.partenaire-impact {
    margin-top: 4px;
}
.partenaire-impact[hidden] { display: none; }
.impact-inner {
    background: var(--gray-50);
    border-left: 3px solid var(--gold-500);
    border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
    padding: 14px 16px;
    font-size: 0.88rem;
    line-height: 1.6;
    color: var(--text-main);
    animation: slideDown 0.25s ease;
}
.impact-inner p { margin: 0; }
.impact-inner .eyebrow { color: var(--gold-600); }

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-8px); }
    to   { opacity: 1; transform: translateY(0); }
}

.partenaire-toggle {
    align-self: flex-start;
    margin-top: auto;
    transition: color 0.15s;
}
.partenaire-toggle[aria-expanded="true"] {
    color: var(--blue-700);
}

/* ----- Responsive ----- */
@media (max-width: 600px) {
    .partenaires-grid { grid-template-columns: 1fr; }
}
</style>

<!-- ============================================================ -->
<!-- JAVASCRIPT : toggle impact                                     -->
<!-- ============================================================ -->
<script>
document.querySelectorAll('.partenaire-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const targetId = btn.dataset.target;
        const block    = document.getElementById(targetId);
        const isOpen   = btn.getAttribute('aria-expanded') === 'true';

        if (isOpen) {
            block.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
            btn.textContent = 'Voir l\'impact ↓';
        } else {
            block.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            btn.textContent = 'Masquer ↑';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
