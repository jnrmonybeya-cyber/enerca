<?php
require_once __DIR__ . '/../config/bootstrap.php';

/* ---- Chargement du contenu depuis la table contenu_site ---- */
$defaults = [
    'trans_hero_titre'    => "Transport de l'électricité",
    'trans_hero_lead'     => "L'ENERCA achemine l'énergie électrique produite vers les zones de consommation grâce à un réseau de lignes haute tension et de postes de transformation.",
    'trans_intro_eyebrow' => "Des centrales aux zones de consommation",
    'trans_intro_h2'      => "Le réseau de transport haute tension",
    'trans_intro_p1'      => "Le transport de l'électricité est le maillon qui relie les sites de production aux réseaux de distribution locaux. L'ENERCA exploite et maintient les lignes haute tension ainsi que les postes de transformation qui jalonnent le territoire centrafricain.",
    'trans_intro_p2'      => "Les équipes réseau veillent en permanence à l'intégrité des ouvrages, à la fiabilité des liaisons et à la continuité de l'acheminement de l'énergie.",
    'trans_bloc1_titre'   => "Lignes haute tension",
    'trans_bloc1_texte'   => "Conception, construction et exploitation des lignes aériennes et souterraines qui transportent l'électricité depuis les centrales vers les postes sources.",
    'trans_bloc2_titre'   => "Postes de transformation",
    'trans_bloc2_texte'   => "Les postes de transformation abaissent la tension pour la rendre compatible avec les réseaux de distribution. Ils sont équipés de systèmes de protection et de télécontrôle.",
    'trans_bloc3_titre'   => "Dispatching & téléconduite",
    'trans_bloc3_texte'   => "Le centre de dispatching assure la supervision en temps réel du réseau de transport, la gestion des flux d'énergie et la coordination des manœuvres d'exploitation.",
    'trans_bloc4_titre'   => "Maintenance des ouvrages",
    'trans_bloc4_texte'   => "L'entretien préventif et curatif des lignes et postes garantit la fiabilité du réseau. Les équipes terrain interviennent sur les incidents et procèdent aux révisions périodiques.",
    'trans_bloc5_titre'   => "Études & développement réseau",
    'trans_bloc5_texte'   => "Les ingénieurs réseau planifient les extensions et renforcements du réseau de transport pour accompagner la croissance de la demande et l'intégration de nouvelles sources d'énergie.",
    'trans_bloc6_titre'   => "Protection & sécurité électrique",
    'trans_bloc6_texte'   => "Les relais de protection détectent et isolent automatiquement les défauts sur le réseau, limitant l'impact des incidents sur la fourniture d'électricité.",
    'trans_metier1_titre' => "Ingénieur réseau HT",
    'trans_metier1_texte' => "Conception, études et supervision des ouvrages de transport haute tension.",
    'trans_metier2_titre' => "Technicien de ligne",
    'trans_metier2_texte' => "Maintenance et dépannage des lignes aériennes et souterraines sur le terrain.",
    'trans_metier3_titre' => "Agent de dispatching",
    'trans_metier3_texte' => "Surveillance en temps réel du réseau et coordination des manœuvres d'exploitation.",
    'trans_metier4_titre' => "Ingénieur protection",
    'trans_metier4_texte' => "Réglage, test et maintenance des systèmes de protection du réseau électrique.",
    'trans_cta_h2'        => "Intégrer le pôle transport",
    'trans_cta_texte'     => "Ingénieurs réseaux, techniciens de ligne, agents de dispatching : l'ENERCA recrute des profils qualifiés pour renforcer ses équipes transport.",
];
$c = $defaults;
try {
    $clefs = array_keys($defaults);
    $in    = implode(',', array_fill(0, count($clefs), '?'));
    $rows  = db()->prepare("SELECT cle, valeur FROM contenu_site WHERE cle IN ($in)");
    $rows->execute($clefs);
    foreach ($rows->fetchAll() as $r) $c[$r['cle']] = $r['valeur'];
} catch (Throwable $e) {}

$pageTitle       = "Transport de l'électricité — ENERCA";
$pageDescription = "Le pôle transport de l'ENERCA : lignes haute tension, postes de transformation et acheminement de l'énergie à travers la République centrafricaine.";

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero" style="padding-bottom:56px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Nos métiers</div>
        <h1 style="font-size:var(--step-3);">🔌 <?= e($c['trans_hero_titre']) ?></h1>
        <p class="hero-lead"><?= e($c['trans_hero_lead']) ?></p>
        <a href="<?= BASE_URL ?>/pages/metiers.php" class="tag" style="margin-top:8px;">← Retour aux métiers</a>
    </div>
</section>

<!-- ===== INTRO ===== -->
<section class="section">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow"><?= e($c['trans_intro_eyebrow']) ?></p>
            <h2><?= e($c['trans_intro_h2']) ?></h2>
            <p><?= e($c['trans_intro_p1']) ?></p>
            <?php if ($c['trans_intro_p2']): ?>
            <p><?= e($c['trans_intro_p2']) ?></p>
            <?php endif; ?>
        </div>
        <div class="card">
            <h4>Le réseau de transport en bref</h4>
            <ul style="display:grid;gap:10px;margin-top:12px;">
                <li>⚡ <strong>Tension :</strong> lignes haute tension (HT) et très haute tension</li>
                <li>🗼 <strong>Ouvrages :</strong> pylônes, câbles aériens et souterrains</li>
                <li>🏭 <strong>Postes HT :</strong> transformation et répartition de l'énergie</li>
                <li>📡 <strong>Téléconduite :</strong> supervision à distance des équipements</li>
                <li>🔧 <strong>Maintenance :</strong> patrouilles régulières et entretien préventif</li>
            </ul>
        </div>
    </div>
</section>

<!-- ===== BLOCS D'ACTIVITÉ ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Activités du pôle transport</p>
            <h2>Nos domaines d'intervention</h2>
        </div>
        <div class="grid grid-3">
            <?php
            $icones = ['🗼','🏭','📡','🔧','📐','🛡️'];
            for ($i = 1; $i <= 6; $i++):
                if (!$c["trans_bloc{$i}_titre"]) continue;
            ?>
            <div class="card">
                <div class="card-icon"><?= $icones[$i-1] ?? '🔌' ?></div>
                <h3><?= e($c["trans_bloc{$i}_titre"]) ?></h3>
                <p><?= e($c["trans_bloc{$i}_texte"]) ?></p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ===== MÉTIERS ===== -->
<section class="section">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Les métiers du transport</p>
            <h2>Des spécialistes du réseau haute tension</h2>
        </div>
        <div class="grid grid-4">
            <?php for ($i = 1; $i <= 4; $i++):
                if (!$c["trans_metier{$i}_titre"]) continue; ?>
            <div class="card">
                <h3><?= e($c["trans_metier{$i}_titre"]) ?></h3>
                <p><?= e($c["trans_metier{$i}_texte"]) ?></p>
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
            <a href="<?= BASE_URL ?>/pages/production.php" class="card" style="text-decoration:none;display:block;">
                <div class="card-icon">⚡</div>
                <h3>Production</h3>
                <p>Hydroélectricité, solaire et thermique pour alimenter le réseau centrafricain.</p>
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
        <h2><?= e($c['trans_cta_h2']) ?></h2>
        <p><?= e($c['trans_cta_texte']) ?></p>
        <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-primary">Nous contacter</a>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
