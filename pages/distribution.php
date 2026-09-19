<?php
require_once __DIR__ . '/../config/bootstrap.php';

/* ---- Chargement du contenu depuis la table contenu_site ---- */
$defaults = [
    'dist_hero_titre'     => "Distribution de l'électricité",
    'dist_hero_lead'      => "L'ENERCA livre l'électricité jusqu'aux foyers, commerces, entreprises et administrations à travers son réseau de distribution moyenne et basse tension.",
    'dist_intro_eyebrow'  => "L'électricité jusqu'aux foyers et entreprises",
    'dist_intro_h2'       => "Le réseau de distribution",
    'dist_intro_p1'       => "La distribution est le dernier maillon de la chaîne électrique avant le compteur du client. L'ENERCA exploite et développe les réseaux moyenne tension (MT) et basse tension (BT) qui desservent les principales zones urbaines et périurbaines du pays.",
    'dist_intro_p2'       => "Les équipes de distribution interviennent sur les raccordements, la maintenance du réseau et le dépannage rapide en cas d'incident pour garantir la continuité de la fourniture.",
    'dist_bloc1_titre'    => "Réseau moyenne tension",
    'dist_bloc1_texte'    => "Le réseau MT constitue l'ossature de la distribution. Il relie les postes sources aux postes de transformation MT/BT répartis dans les quartiers et zones desservies.",
    'dist_bloc2_titre'    => "Réseau basse tension",
    'dist_bloc2_texte'    => "Le réseau BT assure la desserte finale des clients. Il part des postes MT/BT pour alimenter directement les logements, commerces et petites entreprises.",
    'dist_bloc3_titre'    => "Postes MT/BT",
    'dist_bloc3_texte'    => "Les postes de distribution abaissent la tension pour la livraison aux clients finaux. Leur maintenance régulière est essentielle pour la qualité de la fourniture.",
    'dist_bloc4_titre'    => "Raccordements & branchements",
    'dist_bloc4_texte'    => "L'ENERCA réalise les branchements des nouveaux abonnés et gère les extensions de réseau nécessaires pour alimenter les zones en développement.",
    'dist_bloc5_titre'    => "Gestion des pannes",
    'dist_bloc5_texte'    => "Les équipes d'intervention rapide diagnostiquent et réparent les coupures sur le réseau de distribution dans les meilleurs délais pour minimiser la durée des interruptions.",
    'dist_bloc6_titre'    => "Métrologie & comptage",
    'dist_bloc6_texte'    => "La division métrologie assure la gestion du parc de compteurs, leur vérification, leur remplacement et le déploiement des compteurs à prépaiement.",
    'dist_metier1_titre'  => "Ingénieur distribution",
    'dist_metier1_texte'  => "Études, planification et supervision du réseau de distribution MT/BT.",
    'dist_metier2_titre'  => "Technicien réseau",
    'dist_metier2_texte'  => "Exploitation, maintenance et dépannage des ouvrages de distribution sur le terrain.",
    'dist_metier3_titre'  => "Monteur électricien",
    'dist_metier3_texte'  => "Réalisation des travaux de raccordement, pose de câbles et entretien du réseau BT.",
    'dist_metier4_titre'  => "Agent métrologie",
    'dist_metier4_texte'  => "Vérification, pose et maintenance des compteurs d'énergie chez les abonnés.",
    'dist_cta_h2'         => "Intégrer le pôle distribution",
    'dist_cta_texte'      => "Vous êtes technicien réseau, monteur ou ingénieur en génie électrique ? L'ENERCA cherche des profils de terrain et d'études pour développer son réseau de distribution.",
];
$c = $defaults;
try {
    $clefs = array_keys($defaults);
    $in    = implode(',', array_fill(0, count($clefs), '?'));
    $rows  = db()->prepare("SELECT cle, valeur FROM contenu_site WHERE cle IN ($in)");
    $rows->execute($clefs);
    foreach ($rows->fetchAll() as $r) $c[$r['cle']] = $r['valeur'];
} catch (Throwable $e) {}

$pageTitle       = "Distribution de l'électricité — ENERCA";
$pageDescription = "Le pôle distribution de l'ENERCA : alimentation des ménages, entreprises et administrations en électricité à travers la République centrafricaine.";

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero" style="padding-bottom:56px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Nos métiers</div>
        <h1 style="font-size:var(--step-3);">🏘️ <?= e($c['dist_hero_titre']) ?></h1>
        <p class="hero-lead"><?= e($c['dist_hero_lead']) ?></p>
        <a href="<?= BASE_URL ?>/pages/metiers.php" class="tag" style="margin-top:8px;">← Retour aux métiers</a>
    </div>
</section>

<!-- ===== INTRO ===== -->
<section class="section">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow"><?= e($c['dist_intro_eyebrow']) ?></p>
            <h2><?= e($c['dist_intro_h2']) ?></h2>
            <p><?= e($c['dist_intro_p1']) ?></p>
            <?php if ($c['dist_intro_p2']): ?>
            <p><?= e($c['dist_intro_p2']) ?></p>
            <?php endif; ?>
        </div>
        <div class="card">
            <h4>Le réseau de distribution en bref</h4>
            <ul style="display:grid;gap:10px;margin-top:12px;">
                <li>🔵 <strong>Moyenne tension (MT) :</strong> 15 à 33 kV, artères principales</li>
                <li>🟡 <strong>Basse tension (BT) :</strong> 220/380 V, desserte finale</li>
                <li>🏠 <strong>Postes MT/BT :</strong> transformation pour la livraison aux clients</li>
                <li>📍 <strong>Zone desservie :</strong> Bangui et principales villes de RCA</li>
                <li>🔧 <strong>Branchements :</strong> raccordement de nouveaux abonnés</li>
            </ul>
        </div>
    </div>
</section>

<!-- ===== BLOCS D'ACTIVITÉ ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Activités du pôle distribution</p>
            <h2>Nos domaines d'intervention</h2>
        </div>
        <div class="grid grid-3">
            <?php
            $icones = ['🔵','🟡','🏠','🔗','🚨','📊'];
            for ($i = 1; $i <= 6; $i++):
                if (!$c["dist_bloc{$i}_titre"]) continue;
            ?>
            <div class="card">
                <div class="card-icon"><?= $icones[$i-1] ?? '🏘️' ?></div>
                <h3><?= e($c["dist_bloc{$i}_titre"]) ?></h3>
                <p><?= e($c["dist_bloc{$i}_texte"]) ?></p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ===== MÉTIERS ===== -->
<section class="section">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Les métiers de la distribution</p>
            <h2>Des profils de terrain et de bureau d'études</h2>
        </div>
        <div class="grid grid-4">
            <?php for ($i = 1; $i <= 4; $i++):
                if (!$c["dist_metier{$i}_titre"]) continue; ?>
            <div class="card">
                <h3><?= e($c["dist_metier{$i}_titre"]) ?></h3>
                <p><?= e($c["dist_metier{$i}_texte"]) ?></p>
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
            <a href="<?= BASE_URL ?>/pages/transport.php" class="card" style="text-decoration:none;display:block;">
                <div class="card-icon">🔌</div>
                <h3>Transport</h3>
                <p>Acheminement de l'énergie des centrales vers les zones de consommation via les lignes haute tension.</p>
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
        <h2><?= e($c['dist_cta_h2']) ?></h2>
        <p><?= e($c['dist_cta_texte']) ?></p>
        <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-primary">Nous contacter</a>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
