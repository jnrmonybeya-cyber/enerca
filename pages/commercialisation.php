<?php
require_once __DIR__ . '/../config/bootstrap.php';

/* ---- Chargement du contenu depuis la table contenu_site ---- */
$defaults = [
    'com_hero_titre'      => "Commercialisation",
    'com_hero_lead'       => "L'ENERCA gère l'ensemble de la relation commerciale avec ses abonnés : souscription, facturation, prépaiement, recouvrement et traitement des réclamations.",
    'com_intro_eyebrow'   => "Abonnements, facturation et relation client",
    'com_intro_h2'        => "Au service des abonnés",
    'com_intro_p1'        => "Le pôle commercialisation est l'interface entre l'ENERCA et ses clients. Il couvre l'ensemble du cycle de vie d'un abonné : de la demande de branchement jusqu'au recouvrement des créances, en passant par la facturation mensuelle et la gestion des réclamations.",
    'com_intro_p2'        => "L'ENERCA modernise progressivement ses services avec le déploiement des compteurs à prépaiement et la digitalisation des procédures pour offrir une expérience client améliorée.",
    'com_bloc1_titre'     => "Gestion des abonnements",
    'com_bloc1_texte'     => "L'ENERCA gère les souscriptions de nouveaux abonnés, les modifications de contrat (changement de puissance, de tarif) et les résiliations.",
    'com_bloc2_titre'     => "Facturation",
    'com_bloc2_texte'     => "La division facturation assure le relevé des compteurs, le calcul de la consommation, l'application des tarifs en vigueur et l'édition des factures.",
    'com_bloc3_titre'     => "Recouvrement",
    'com_bloc3_texte'     => "Le recouvrement des créances est essentiel à l'équilibre financier de l'entreprise. Les agents de recouvrement gèrent les relances, les plans d'apurement et, si nécessaire, les coupures pour impayés.",
    'com_bloc4_titre'     => "Compteurs prépayés & digital",
    'com_bloc4_texte'     => "L'ENERCA déploie des compteurs à prépaiement (standard STS) permettant aux clients de recharger leur crédit d'énergie via mobile money ou points de vente agréés.",
    'com_bloc5_titre'     => "Agences clientèle",
    'com_bloc5_texte'     => "Les agences de l'ENERCA accueillent les clients pour toutes leurs démarches : souscription, réclamation, paiement de factures et renseignements tarifaires.",
    'com_bloc6_titre'     => "Études commerciales & statistiques",
    'com_bloc6_texte'     => "La division études commerciales analyse les données de consommation, suit les indicateurs clés (taux de recouvrement, taux de couverture) et produit les rapports de gestion.",
    'com_tarif1_titre'    => "Tarif domestique",
    'com_tarif1_texte'    => "Destiné aux ménages et aux petits consommateurs résidentiels. Ce tarif est progressif et tient compte du niveau de consommation mensuelle.",
    'com_tarif2_titre'    => "Tarif commercial & BT",
    'com_tarif2_texte'    => "Pour les commerces, artisans et entreprises raccordés en basse tension. Inclut une prime fixe et une part variable selon la consommation.",
    'com_tarif3_titre'    => "Tarif industriel MT",
    'com_tarif3_texte'    => "Réservé aux grands consommateurs raccordés en moyenne tension (industries, hôtels, administrations). Soumis à des contrats spécifiques.",
    'com_metier1_titre'   => "Chargé de clientèle",
    'com_metier1_texte'   => "Accueil, traitement des demandes et fidélisation des abonnés en agence.",
    'com_metier2_titre'   => "Agent de facturation",
    'com_metier2_texte'   => "Relevé des compteurs, calcul de la consommation et édition des factures.",
    'com_metier3_titre'   => "Agent de recouvrement",
    'com_metier3_texte'   => "Suivi des impayés, relances clients et gestion des plans d'apurement.",
    'com_metier4_titre'   => "Analyste commercial",
    'com_metier4_texte'   => "Analyse des données de vente, suivi des KPI et élaboration des rapports de gestion.",
];
$c = $defaults;
try {
    $clefs = array_keys($defaults);
    $in    = implode(',', array_fill(0, count($clefs), '?'));
    $rows  = db()->prepare("SELECT cle, valeur FROM contenu_site WHERE cle IN ($in)");
    $rows->execute($clefs);
    foreach ($rows->fetchAll() as $r) $c[$r['cle']] = $r['valeur'];
} catch (Throwable $e) {}

$pageTitle       = "Commercialisation — ENERCA";
$pageDescription = "Le pôle commercialisation de l'ENERCA : abonnements, facturation, prépaiement, recouvrement et relation client en République centrafricaine.";

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero" style="padding-bottom:56px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Nos métiers</div>
        <h1 style="font-size:var(--step-3);">💳 <?= e($c['com_hero_titre']) ?></h1>
        <p class="hero-lead"><?= e($c['com_hero_lead']) ?></p>
        <a href="<?= BASE_URL ?>/pages/metiers.php" class="tag" style="margin-top:8px;">← Retour aux métiers</a>
    </div>
</section>

<!-- ===== INTRO ===== -->
<section class="section">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow"><?= e($c['com_intro_eyebrow']) ?></p>
            <h2><?= e($c['com_intro_h2']) ?></h2>
            <p><?= e($c['com_intro_p1']) ?></p>
            <?php if ($c['com_intro_p2']): ?>
            <p><?= e($c['com_intro_p2']) ?></p>
            <?php endif; ?>
        </div>
        <div class="card">
            <h4>Les services aux abonnés</h4>
            <ul style="display:grid;gap:10px;margin-top:12px;">
                <li>📝 <strong>Abonnement :</strong> demande et suivi en ligne ou en agence</li>
                <li>🧾 <strong>Facturation :</strong> relevé, calcul et édition des factures</li>
                <li>💰 <strong>Paiement :</strong> mobile money, agences, en ligne</li>
                <li>📱 <strong>Prépaiement :</strong> compteurs STS, recharge à distance</li>
                <li>📞 <strong>Réclamations :</strong> traitement des litiges et signalements</li>
            </ul>
        </div>
    </div>
</section>

<!-- ===== BLOCS D'ACTIVITÉ ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Activités du pôle commercialisation</p>
            <h2>Nos domaines d'intervention</h2>
        </div>
        <div class="grid grid-3">
            <?php
            $icones = ['📝','🧾','💰','📱','🏢','📊'];
            for ($i = 1; $i <= 6; $i++):
                if (!$c["com_bloc{$i}_titre"]) continue;
            ?>
            <div class="card">
                <div class="card-icon"><?= $icones[$i-1] ?? '💳' ?></div>
                <h3><?= e($c["com_bloc{$i}_titre"]) ?></h3>
                <p><?= e($c["com_bloc{$i}_texte"]) ?></p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ===== TARIFS ===== -->
<section class="section">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Tarification</p>
            <h2>Des tarifs adaptés à chaque usage</h2>
        </div>
        <div class="grid grid-3">
            <?php
            $tarifsIcones = ['🏠','🏪','🏭'];
            for ($i = 1; $i <= 3; $i++):
                if (!$c["com_tarif{$i}_titre"]) continue;
            ?>
            <div class="card">
                <div class="card-icon"><?= $tarifsIcones[$i-1] ?></div>
                <h3><?= e($c["com_tarif{$i}_titre"]) ?></h3>
                <p><?= e($c["com_tarif{$i}_texte"]) ?></p>
            </div>
            <?php endfor; ?>
        </div>
        <div class="alert alert-info" style="margin-top:24px;">
            Pour connaître les tarifs en vigueur, contactez l'ENERCA ou rendez-vous dans une agence clientèle.
            <a href="<?= BASE_URL ?>/pages/contact.php" style="font-weight:600;margin-left:8px;">Contactez-nous →</a>
        </div>
    </div>
</section>

<!-- ===== MÉTIERS ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Les métiers de la commercialisation</p>
            <h2>Des profils orientés service client</h2>
        </div>
        <div class="grid grid-4">
            <?php for ($i = 1; $i <= 4; $i++):
                if (!$c["com_metier{$i}_titre"]) continue; ?>
            <div class="card">
                <h3><?= e($c["com_metier{$i}_titre"]) ?></h3>
                <p><?= e($c["com_metier{$i}_texte"]) ?></p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ===== NAVIGATION MÉTIERS ===== -->
<section class="section">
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
                <p>Acheminement de l'énergie des centrales vers les zones de consommation.</p>
                <span class="btn btn-ghost btn-sm" style="margin-top:8px;">Découvrir →</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/distribution.php" class="card" style="text-decoration:none;display:block;">
                <div class="card-icon">🏘️</div>
                <h3>Distribution</h3>
                <p>Livraison de l'électricité aux ménages, entreprises et administrations publiques.</p>
                <span class="btn btn-ghost btn-sm" style="margin-top:8px;">Découvrir →</span>
            </a>
        </div>
    </div>
</section>

<!-- ===== CTA ===== -->
<section class="section section-dark">
    <div class="container" style="text-align:center;max-width:640px;">
        <p class="eyebrow" style="color:var(--gold-400)">Branchement</p>
        <h2>Raccordez-vous au réseau ENERCA</h2>
        <p>Consultez les types de branchement disponibles et rendez-vous dans une agence pour effectuer votre demande de raccordement.</p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:8px;">
            <a href="<?= BASE_URL ?>/pages/branchement.php" class="btn btn-primary">Types de branchement</a>
            <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-ghost">Nous contacter</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
