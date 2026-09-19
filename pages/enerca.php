<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "L'ENERCA — Présentation, missions et valeurs";
$pageDescription = "Présentation de l'ENERCA : missions, vision, valeurs, organisation et métiers de l'entreprise nationale de l'électricité en RCA.";

/* ---- Chargement du contenu dynamique depuis la table contenu_site ---- */
$c = [];
$defaults = [
    'presentation_titre'    => "Une entreprise au service de l'énergie nationale",
    'presentation_texte1'   => "L'ENERCA — Énergie Centrafricaine — est l'opérateur historique du secteur électrique en République centrafricaine. Créée le 25 octobre 1967, elle intervient sur l'ensemble de la chaîne de valeur de l'électricité : production, transport, distribution et commercialisation.",
    'presentation_texte2'   => "Elle exploite notamment le complexe hydroélectrique de Boali, les centrales solaires de Sakaï et Danzi, ainsi que la centrale thermique de Bangui, et poursuit la modernisation de son réseau.",
    'presentation_creation' => '25 octobre 1967',
    'presentation_zone'     => 'République centrafricaine',
    'direction_texte'       => "Les informations relatives à la direction générale de l'ENERCA (composition, mandat) seront publiées ici après validation officielle par l'entreprise.",
    'dg_nom'                => '',
    'dg_titre'              => 'Directeur Général',
    'dg_biographie'         => '',
    'vision_texte'          => "L'ENERCA œuvre à l'extension et à la modernisation de son réseau pour améliorer l'accès à l'électricité, diversifier ses sources de production — hydroélectricité, solaire, thermique — et renforcer la fiabilité de la fourniture sur l'ensemble du territoire centrafricain.",
    'vision_citation'       => '« Une énergie fiable, accessible et durable pour accompagner le développement du pays. »',
    'valeur_1_titre' => 'Service public', 'valeur_1_texte' => "Une mission d'intérêt général au service de la population.",
    'valeur_2_titre' => 'Fiabilité',      'valeur_2_texte' => "La continuité et la qualité de la fourniture d'électricité.",
    'valeur_3_titre' => 'Transparence',   'valeur_3_texte' => "Une information claire vis-à-vis des clients et partenaires.",
    'valeur_4_titre' => 'Modernisation',  'valeur_4_texte' => "La digitalisation et l'amélioration continue du réseau.",
    'chiffre_1_valeur' => '15', 'chiffre_1_unite' => 'MWc', 'chiffre_1_label' => 'Sakaï 1',
    'chiffre_2_valeur' => '25', 'chiffre_2_unite' => 'MWc', 'chiffre_2_label' => 'Danzi',
    'chiffre_3_valeur' => '10', 'chiffre_3_unite' => 'MW',  'chiffre_3_label' => 'Centrale thermique de Bangui',
    'chiffre_4_valeur' => '60', 'chiffre_4_unite' => 'MW',  'chiffre_4_label' => 'Objectif Sakaï 2',
    'chiffres_note'    => "Données à valider auprès de l'ENERCA avant publication officielle.",
];
$c = $defaults;
try {
    $rows = db()->query("SELECT cle, valeur FROM contenu_site")->fetchAll();
    foreach ($rows as $r) {
        if (isset($c[$r['cle']]) || array_key_exists($r['cle'], $defaults)) {
            $c[$r['cle']] = $r['valeur'];
        }
    }
} catch (Throwable $e) { /* table pas encore créée — on garde les defaults */ }

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Présentation institutionnelle</div>
        <h1 style="font-size:var(--step-3);">L'ENERCA</h1>
        <p class="hero-lead">L'entreprise nationale chargée de la production, du transport, de la distribution et de la commercialisation de l'électricité en République centrafricaine.</p>
    </div>
</section>

<!-- Sous-navigation -->
<nav class="container" aria-label="Sommaire de la page" style="display:flex;gap:8px;flex-wrap:wrap;padding:24px;">
    <a href="#presentation" class="tag">Présentation</a>
    <a href="#missions"     class="tag">Missions</a>
    <a href="#vision"       class="tag">Vision</a>
    <a href="#valeurs"      class="tag">Valeurs</a>
    <a href="#metiers"      class="tag">Nos métiers</a>
    <a href="#chiffres"     class="tag">Chiffres clés</a>
</nav>

<!-- ============================================================ -->
<!-- PRÉSENTATION                                                   -->
<!-- ============================================================ -->
<section class="section" id="presentation">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow">Présentation</p>
            <h2><?= e($c['presentation_titre']) ?></h2>
            <p><?= e($c['presentation_texte1']) ?></p>
            <?php if ($c['presentation_texte2']): ?>
                <p><?= e($c['presentation_texte2']) ?></p>
            <?php endif; ?>
        </div>
        <div class="card">
            <h4>Repères</h4>
            <ul style="display:grid;gap:10px;margin-top:12px;">
                <li>📅 <strong>Création :</strong> <?= e($c['presentation_creation']) ?></li>
                <li>⚡ <strong>Secteur :</strong> production, transport, distribution</li>
                <li>🌍 <strong>Zone d'intervention :</strong> <?= e($c['presentation_zone']) ?></li>
                <li>🏛️ <strong>Statut :</strong> entreprise nationale</li>
            </ul>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!-- MISSIONS                                                       -->
<!-- ============================================================ -->
<section class="section section-alt" id="missions">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Missions</p>
            <h2>Ce que fait l'ENERCA</h2>
        </div>
        <div class="grid grid-4">
            <div class="card"><div class="card-icon">01</div><h3>Produire</h3><p>Assurer la production d'électricité à partir de sources hydroélectriques, solaires et thermiques.</p></div>
            <div class="card"><div class="card-icon">02</div><h3>Transporter</h3><p>Acheminer l'électricité produite vers les zones de consommation sur l'ensemble du territoire.</p></div>
            <div class="card"><div class="card-icon">03</div><h3>Distribuer</h3><p>Fournir l'électricité aux ménages, commerces, entreprises et administrations.</p></div>
            <div class="card"><div class="card-icon">04</div><h3>Commercialiser</h3><p>Gérer les abonnements, la facturation, le prépaiement et la relation client.</p></div>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!-- VISION                                                         -->
<!-- ============================================================ -->
<section class="section" id="vision">
    <div class="container grid grid-2" style="align-items:center;gap:48px;">
        <div>
            <p class="eyebrow">Vision</p>
            <h2>Un accès fiable et durable à l'électricité pour tous</h2>
            <p><?= e($c['vision_texte']) ?></p>
        </div>
        <div class="card">
            <p style="font-family:var(--font-display);font-size:1.3rem;color:var(--blue-800);font-style:italic;">
                <?= e($c['vision_citation']) ?>
            </p>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!-- VALEURS                                                        -->
<!-- ============================================================ -->
<section class="section section-alt" id="valeurs">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Valeurs</p>
            <h2>Les principes qui nous guident</h2>
        </div>
        <div class="grid grid-4">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <?php if ($c["valeur_{$i}_titre"]): ?>
                    <div class="card">
                        <h3><?= e($c["valeur_{$i}_titre"]) ?></h3>
                        <p><?= e($c["valeur_{$i}_texte"]) ?></p>
                    </div>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!-- MÉTIERS                                                        -->
<!-- ============================================================ -->
<section class="section" id="metiers">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Nos métiers</p>
            <h2>Des compétences techniques variées</h2>
        </div>
        <div class="grid grid-4">
            <div class="card"><h3>Ingénierie de production</h3><p>Exploitation et maintenance des centrales hydroélectriques, solaires et thermiques.</p></div>
            <div class="card"><h3>Réseaux &amp; transport</h3><p>Conception, exploitation et maintenance des lignes de transport et de distribution.</p></div>
            <div class="card"><h3>Relation client</h3><p>Abonnements, facturation, service après-vente et gestion des pannes.</p></div>
            <div class="card"><h3>Digital &amp; SCADA</h3><p>Supervision du réseau, compteurs à prépaiement, digitalisation des services.</p></div>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!-- CHIFFRES CLÉS                                                  -->
<!-- ============================================================ -->
<section class="section section-alt" id="chiffres">
    <div class="container">
        <div class="section-head center">
            <p class="eyebrow">Chiffres clés</p>
            <h2>L'ENERCA en quelques données</h2>
        </div>
        <div class="grid grid-4">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <?php if ($c["chiffre_{$i}_valeur"]): ?>
                    <div class="card text-center">
                        <div class="dash-card">
                            <span class="kpi">
                                <?= e($c["chiffre_{$i}_valeur"]) ?><span class="unit"><?= e($c["chiffre_{$i}_unite"]) ?></span>
                            </span>
                            <div class="label"><?= e($c["chiffre_{$i}_label"]) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
        <?php if ($c['chiffres_note']): ?>
            <p style="font-size:.8rem;color:var(--gray-400);margin-top:16px;"><?= e($c['chiffres_note']) ?></p>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
