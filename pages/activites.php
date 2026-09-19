<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "Nos activités — ENERCA";
$pageDescription = "Production, transport, distribution et commercialisation de l'électricité par l'ENERCA en République centrafricaine.";
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Chaîne de valeur de l'électricité</div>
        <h1 style="font-size:var(--step-3);">Nos activités</h1>
        <p class="hero-lead">De la production à la facturation, découvrez les quatre grands métiers de l'ENERCA.</p>
    </div>
</section>

<section class="section" id="production">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow">01 — Production</p>
            <h2>Hydroélectricité, solaire et thermique</h2>
            <p>L'ENERCA diversifie ses sources de production pour renforcer la fiabilité de la fourniture d'électricité :</p>
            <ul style="display:grid;gap:10px;">
                <li>💧 <strong>Hydroélectricité</strong> — complexe de Boali (Boali I, II, II Bis).</li>
                <li>☀️ <strong>Solaire</strong> — centrales de Sakaï 1 et Danzi, avec stockage par batteries.</li>
                <li>🔥 <strong>Thermique</strong> — centrale de Bangui, capacité complémentaire.</li>
            </ul>
            <a href="<?= BASE_URL ?>/pages/infrastructures.php" class="btn btn-ghost">Voir les infrastructures</a>
        </div>
        <div class="grid grid-2" style="gap:16px;">
            <div class="card"><h4>Hydroélectricité</h4><p>Boali</p></div>
            <div class="card"><h4>Solaire</h4><p>Sakaï · Danzi</p></div>
            <div class="card"><h4>Thermique</h4><p>Bangui — 10 MW</p></div>
            <div class="card"><h4>Stockage</h4><p>Danzi — ≈30 MWh</p></div>
        </div>
    </div>
</section>

<section class="section section-alt" id="transport">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div class="card" style="order:2;">
            <h4>Modernisation en cours</h4>
            <p>Déploiement progressif d'un système SCADA pour la supervision du réseau électrique national.</p>
        </div>
        <div>
            <p class="eyebrow">02 — Transport</p>
            <h2>Des centrales vers les zones de consommation</h2>
            <p>Le réseau de transport achemine l'électricité produite dans les centrales — Boali, Sakaï, Danzi, Bangui — jusqu'aux postes de distribution répartis sur le territoire, en s'appuyant sur une modernisation continue des infrastructures et des outils de supervision.</p>
        </div>
    </div>
</section>

<section class="section" id="distribution">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">03 — Distribution</p>
            <h2>L'électricité au plus près des usagers</h2>
        </div>
        <div class="grid grid-4">
            <div class="card"><h3>Ménages</h3><p>Alimentation électrique des foyers et quartiers résidentiels.</p></div>
            <div class="card"><h3>Commerces</h3><p>Fourniture adaptée aux besoins des commerces et petites entreprises.</p></div>
            <div class="card"><h3>Entreprises</h3><p>Solutions pour les besoins industriels et professionnels.</p></div>
            <div class="card"><h3>Administrations</h3><p>Alimentation des bâtiments et services publics.</p></div>
        </div>
    </div>
</section>

<section class="section section-alt" id="commercialisation">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">04 — Commercialisation</p>
            <h2>Abonnement, facturation, paiement</h2>
        </div>
        <div class="grid grid-4">
            <div class="card"><h3>Abonnements</h3><p>Souscription et gestion des contrats de fourniture.</p></div>
            <div class="card"><h3>Facturation</h3><p>Émission et suivi des factures de consommation.</p></div>
            <div class="card"><h3>Compteurs &amp; prépaiement</h3><p>Déploiement de compteurs à prépaiement pour un meilleur suivi de la consommation.</p></div>
            <div class="card"><h3>Paiements &amp; service client</h3><p>Moyens de paiement multiples et accompagnement des abonnés.</p></div>
        </div>
        <div class="text-center" style="margin-top:32px;">
            <a href="<?= BASE_URL ?>/client/connexion.php" class="btn btn-primary">Accéder à mon espace client</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
