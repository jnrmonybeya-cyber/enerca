<?php
require_once __DIR__ . '/../config/bootstrap.php';

/* ---- Chargement du contenu depuis la table contenu_site ---- */
$defaults = [
    'prod_hero_titre'     => "Production d'électricité",
    'prod_hero_lead'      => "L'ENERCA exploite un parc de production diversifié — hydroélectrique, solaire et thermique — pour alimenter la République centrafricaine en électricité.",
    'prod_intro_eyebrow'  => "Hydroélectricité, solaire & thermique",
    'prod_intro_h2'       => "Un parc de production diversifié",
    'prod_intro_p1'       => "L'ENERCA assure la production d'électricité à partir de trois sources complémentaires : l'hydroélectricité qui constitue la colonne vertébrale de l'offre, le solaire photovoltaïque en forte croissance, et la thermique pour garantir la continuité de service.",
    'prod_intro_p2'       => "Les équipes de production veillent 24h/24 à l'exploitation et à la maintenance des installations afin d'assurer une fourniture stable et fiable.",
    'prod_chiffres_titre' => "Chiffres clés — Production",
    'prod_chiffre_1'      => "💧 Boali I & II : principal complexe hydroélectrique du pays",
    'prod_chiffre_2'      => "☀️ Sakaï 1 : 15 MWc de capacité solaire installée",
    'prod_chiffre_3'      => "🔋 Danzi : 25 MWc avec stockage par batteries",
    'prod_chiffre_4'      => "🏭 Thermique Bangui : 10 MW de puissance installée",
    'prod_chiffre_5'      => "🎯 Sakaï 2 : objectif 60 MW à venir",
    'prod_bloc1_titre'    => "Complexe de Boali",
    'prod_bloc1_texte'    => "Le complexe hydroélectrique de Boali (Boali I, Boali II et Boali II bis) est la principale source d'électricité de la RCA. Il exploite les chutes de la rivière Mbali à environ 80 km de Bangui.",
    'prod_bloc2_titre'    => "Centrale solaire de Sakaï",
    'prod_bloc2_texte'    => "La centrale solaire de Sakaï (15 MWc) représente un tournant dans la diversification du mix énergétique centrafricain. Elle produit de l'énergie propre en journée et contribue à la réduction de la dépendance aux combustibles fossiles.",
    'prod_bloc3_titre'    => "Centrale solaire de Danzi",
    'prod_bloc3_texte'    => "La centrale de Danzi (25 MWc) se distingue par son système de stockage par batteries (BESS), permettant de restituer l'énergie solaire en soirée et de stabiliser le réseau.",
    'prod_bloc4_titre'    => "Centrale thermique de Bangui",
    'prod_bloc4_texte'    => "La centrale thermique de Bangui assure la fourniture d'appoint lors des périodes de faible hydraulicité ou d'entretien des centrales renouvelables. Ses groupes électrogènes garantissent la continuité de service.",
    'prod_bloc5_titre'    => "Ingénierie & maintenance",
    'prod_bloc5_texte'    => "Les équipes d'ingénierie de production assurent la maintenance préventive et curative de l'ensemble des installations, en collaboration avec les constructeurs et partenaires techniques internationaux.",
    'prod_bloc6_titre'    => "Dispatching & supervision",
    'prod_bloc6_texte'    => "Le centre de dispatching supervise en temps réel l'ensemble du parc de production, coordonne l'injection sur le réseau de transport et optimise la répartition des sources selon la demande.",
    'prod_metier1_titre'  => "Ingénieur en énergie",
    'prod_metier1_texte'  => "Conception, optimisation et supervision des installations de production d'électricité.",
    'prod_metier2_titre'  => "Technicien d'exploitation",
    'prod_metier2_texte'  => "Conduite des groupes de production, relevé des paramètres et maintenance de premier niveau.",
    'prod_metier3_titre'  => "Électromécanicien",
    'prod_metier3_texte'  => "Maintenance des turbines, alternateurs, transformateurs et équipements électromécaniques.",
    'prod_metier4_titre'  => "Hydrologue",
    'prod_metier4_texte'  => "Suivi des débits, prévision des apports en eau et optimisation de la production hydroélectrique.",
    'prod_cta_h2'         => "Intégrer le pôle production",
    'prod_cta_texte'      => "Vous êtes ingénieur, technicien ou électromécanicien ? L'ENERCA recrute régulièrement des profils techniques pour ses sites de production.",
];
$c = $defaults;
try {
    $clefs = array_keys($defaults);
    $in    = implode(',', array_fill(0, count($clefs), '?'));
    $rows  = db()->prepare("SELECT cle, valeur FROM contenu_site WHERE cle IN ($in)");
    $rows->execute($clefs);
    foreach ($rows->fetchAll() as $r) $c[$r['cle']] = $r['valeur'];
} catch (Throwable $e) { /* table absente : on garde les defaults */ }

$pageTitle       = "Production d'électricité — ENERCA";
$pageDescription = "Découvrez le pôle production de l'ENERCA : hydroélectricité (Boali), centrales solaires (Sakaï, Danzi) et centrale thermique de Bangui.";

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero" style="padding-bottom:56px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Nos métiers</div>
        <h1 style="font-size:var(--step-3);">⚡ <?= e($c['prod_hero_titre']) ?></h1>
        <p class="hero-lead"><?= e($c['prod_hero_lead']) ?></p>
        <a href="<?= BASE_URL ?>/pages/metiers.php" class="tag" style="margin-top:8px;">← Retour aux métiers</a>
    </div>
</section>

<!-- ===== INTRO ===== -->
<section class="section">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow"><?= e($c['prod_intro_eyebrow']) ?></p>
            <h2><?= e($c['prod_intro_h2']) ?></h2>
            <p><?= e($c['prod_intro_p1']) ?></p>
            <?php if ($c['prod_intro_p2']): ?>
            <p><?= e($c['prod_intro_p2']) ?></p>
            <?php endif; ?>
        </div>
        <div class="card">
            <h4><?= e($c['prod_chiffres_titre']) ?></h4>
            <ul style="display:grid;gap:10px;margin-top:12px;">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <?php if ($c["prod_chiffre_$i"]): ?>
                        <li><?= e($c["prod_chiffre_$i"]) ?></li>
                    <?php endif; ?>
                <?php endfor; ?>
            </ul>
        </div>
    </div>
</section>

<!-- ===== BLOCS D'ACTIVITÉ ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Sites de production</p>
            <h2>Nos installations</h2>
        </div>
        <div class="grid grid-3">
            <?php
            $icones = ['💧','☀️','🔋','🏭','🔬','📡'];
            for ($i = 1; $i <= 6; $i++):
                if (!$c["prod_bloc{$i}_titre"]) continue;
            ?>
            <div class="card">
                <div class="card-icon"><?= $icones[$i-1] ?? '⚡' ?></div>
                <h3><?= e($c["prod_bloc{$i}_titre"]) ?></h3>
                <p><?= e($c["prod_bloc{$i}_texte"]) ?></p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ===== MÉTIERS ===== -->
<section class="section">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Les métiers de la production</p>
            <h2>Des profils techniques spécialisés</h2>
        </div>
        <div class="grid grid-4">
            <?php for ($i = 1; $i <= 4; $i++):
                if (!$c["prod_metier{$i}_titre"]) continue; ?>
            <div class="card">
                <h3><?= e($c["prod_metier{$i}_titre"]) ?></h3>
                <p><?= e($c["prod_metier{$i}_texte"]) ?></p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ===== NAVIGATION MÉTIERS ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Nos autres métiers</p>
            <h2>Toute la chaîne de valeur</h2>
        </div>
        <div class="grid grid-3">
            <a href="<?= BASE_URL ?>/pages/transport.php" class="card" style="text-decoration:none;display:block;">
                <div class="card-icon">🔌</div>
                <h3>Transport</h3>
                <p>Acheminement de l'énergie des centrales vers les zones de consommation via les lignes haute tension.</p>
                <span class="btn btn-ghost btn-sm" style="margin-top:8px;">Découvrir →</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/distribution.php" class="card" style="text-decoration:none;display:block;">
                <div class="card-icon">🏘️</div>
                <h3>Distribution</h3>
                <p>Livraison de l'électricité aux ménages, entreprises et administrations publiques.</p>
                <span class="btn btn-ghost btn-sm" style="margin-top:8px;">Découvrir →</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/commercialisation.php" class="card" style="text-decoration:none;display:block;">
                <div class="card-icon">💳</div>
                <h3>Commercialisation</h3>
                <p>Abonnements, facturation, prépaiement et gestion de la relation client.</p>
                <span class="btn btn-ghost btn-sm" style="margin-top:8px;">Découvrir →</span>
            </a>
        </div>
    </div>
</section>

<!-- ===== CTA ===== -->
<section class="section section-dark">
    <div class="container" style="text-align:center;max-width:640px;">
        <p class="eyebrow" style="color:var(--gold-400)">Rejoindre l'ENERCA</p>
        <h2><?= e($c['prod_cta_h2']) ?></h2>
        <p><?= e($c['prod_cta_texte']) ?></p>
        <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-primary">Nous contacter</a>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
