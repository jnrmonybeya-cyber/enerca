<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle       = "Nos métiers — ENERCA";
$pageDescription = "Les grands pôles d'activité de l'ENERCA : production d'électricité, transport, distribution et commercialisation en République centrafricaine.";

/* ---------- Métiers depuis la base ---------- */
$metiers = [];
try {
    $metiers = db()->query(
        "SELECT * FROM metiers WHERE actif = 1 ORDER BY ordre ASC"
    )->fetchAll();
} catch (Throwable $e) { $metiers = []; }

/* Fallback statique si la table n'existe pas encore */
if (empty($metiers)) {
    $metiers = [
        ['slug'=>'production',        'titre'=>'Production',        'icone'=>'⚡', 'accroche'=>'Hydroélectricité, solaire et thermique',              'texte'=>"L'ENERCA exploite un parc de production diversifié : le complexe hydroélectrique de Boali (Boali I, II et II bis), les centrales solaires de Sakaï (15 MWc) et de Danzi (25 MWc avec stockage), ainsi que la centrale thermique de Bangui."],
        ['slug'=>'transport',         'titre'=>'Transport',         'icone'=>'🔌', 'accroche'=>'Des centrales aux zones de consommation',              'texte'=>"L'ENERCA assure l'acheminement de l'énergie électrique depuis les sites de production jusqu'aux postes de distribution, via un réseau de lignes haute tension qui couvre les principales artères du territoire."],
        ['slug'=>'distribution',      'titre'=>'Distribution',      'icone'=>'🏘️', 'accroche'=>"L'électricité jusqu'aux foyers et entreprises",        'texte'=>"Le réseau de distribution de l'ENERCA dessert les ménages, les commerces, les entreprises et les administrations publiques dans les principales zones urbaines du pays."],
        ['slug'=>'commercialisation', 'titre'=>'Commercialisation', 'icone'=>'💳', 'accroche'=>'Abonnements, facturation et relation client',           'texte'=>"L'ENERCA gère l'ensemble de la relation commerciale avec ses clients : souscription des abonnements, relevé et facturation, recouvrement, gestion des réclamations et des pannes."],
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero" style="padding-bottom:56px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div>
            <div class="hero-eyebrow"><span class="dot"></span> Pôles d'activité</div>
            <h1 style="font-size:var(--step-3);">Nos métiers</h1>
            <p class="hero-lead">De la production à la commercialisation, l'ENERCA maîtrise l'ensemble de la chaîne de valeur de l'électricité en République centrafricaine.</p>
        </div>
    </div>
</section>

<!-- ===== NAVIGATION INTERNE ===== -->
<nav class="container" aria-label="Pôles d'activité" style="display:flex;gap:8px;flex-wrap:wrap;padding-bottom:8px;">
    <?php foreach ($metiers as $m): ?>
    <a href="#metier-<?= e($m['slug']) ?>" class="tag"><?= e($m['icone']) ?> <?= e($m['titre']) ?></a>
    <?php endforeach; ?>
</nav>

<!-- ===== BLOCS MÉTIERS ===== -->
<section class="section">
    <div class="container">
        <?php foreach ($metiers as $i => $m):
            $isAlt = ($i % 2 === 1); ?>
        <div id="metier-<?= e($m['slug']) ?>"
             class="metier-bloc <?= $isAlt ? 'metier-bloc-alt' : '' ?>">

            <div class="metier-icon-wrap">
                <span class="metier-icon"><?= e($m['icone']) ?></span>
                <span class="metier-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
            </div>

            <div class="metier-content">
                <p class="eyebrow"><?= e($m['accroche']) ?></p>
                <h2><?= e($m['titre']) ?></h2>
                <div class="metier-texte">
                    <?php foreach (explode("\n", $m['texte']) as $para):
                        $para = trim($para);
                        if ($para): ?>
                        <p><?= e($para) ?></p>
                    <?php endif; endforeach; ?>
                </div>
                <a href="<?= BASE_URL ?>/pages/<?= e($m['slug']) ?>.php"
                   class="btn btn-ghost btn-sm">En savoir plus →</a>
            </div>
        </div>
        <?php if ($i < count($metiers) - 1): ?>
            <hr class="metier-divider">
        <?php endif; ?>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== CTA ===== -->
<section class="section section-dark">
    <div class="container" style="text-align:center;max-width:640px;">
        <p class="eyebrow" style="color:var(--gold-400)">Rejoindre l'ENERCA</p>
        <h2>Construire l'énergie de demain</h2>
        <p>L'ENERCA recherche régulièrement des professionnels qualifiés pour renforcer ses équipes techniques et administratives.</p>
        <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-primary">Nous contacter</a>
    </div>
</section>

<style>
.metier-bloc {
    display: grid;
    grid-template-columns: 120px 1fr;
    gap: clamp(24px, 5vw, 64px);
    align-items: start;
    padding: clamp(32px, 5vw, 56px) 0;
}
.metier-bloc-alt { direction: rtl; }
.metier-bloc-alt > * { direction: ltr; }
.metier-icon-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding-top: 8px;
}
.metier-icon {
    font-size: 3rem;
    width: 80px; height: 80px;
    background: var(--blue-50, #eff6ff);
    border: 2px solid var(--blue-100, #dbeafe);
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
}
.metier-num {
    font-family: var(--font-data);
    font-size: .75rem;
    font-weight: 700;
    color: var(--gray-300);
    letter-spacing: .1em;
}
.metier-content h2  { margin: 4px 0 16px; }
.metier-texte p     { margin: 0 0 12px; line-height: 1.75; color: var(--text-main); }
.metier-divider     { border: none; border-top: 1px solid var(--border); margin: 0; }

@media (max-width: 640px) {
    .metier-bloc     { grid-template-columns: 1fr; gap: 16px; }
    .metier-bloc-alt { direction: ltr; }
    .metier-icon-wrap { flex-direction: row; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
