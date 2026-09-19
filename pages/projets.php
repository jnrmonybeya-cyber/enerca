<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "Nos projets — ENERCA";
$pageDescription = "Projets en service, en développement et futurs de l'ENERCA : Boali, Sakaï 1, Danzi, Sakaï 2 et la modernisation du réseau.";

$projetsParCategorie = ['en_service' => [], 'en_developpement' => [], 'futur' => []];
try {
    $stmt = db()->query("SELECT * FROM projets ORDER BY date_debut ASC");
    foreach ($stmt->fetchAll() as $p) {
        $projetsParCategorie[$p['categorie']][] = $p;
    }
} catch (Throwable $e) {
    // Base non initialisée : la page affiche le contenu de référence ci-dessous.
}

require_once __DIR__ . '/../includes/header.php';

// Contenu de référence tiré du cahier des charges (utilisé si la base est vide)
$refServis = [
    ['nom' => 'Boali (I, II, II Bis)', 'desc' => 'Complexe hydroélectrique historique, colonne vertébrale de la production nationale.'],
    ['nom' => 'Sakaï 1', 'desc' => 'Centrale solaire de 15 MWc, réalisée avec la coopération sino-centrafricaine.'],
    ['nom' => 'Danzi', 'desc' => 'Centrale solaire photovoltaïque d\'environ 25 MWc avec ≈30 MWh de stockage par batteries.'],
    ['nom' => 'Centrale thermique de Bangui', 'desc' => 'Capacité complémentaire de 10 MW pour sécuriser la fourniture.'],
];
$refDeveloppement = [
    ['nom' => 'Sakaï 2', 'desc' => 'Projet solaire majeur — objectif annoncé de 60 MW, première tranche de 15 MW présentée pour 2026 (sous réserve de validation officielle).'],
    ['nom' => 'Extensions solaires', 'desc' => 'Poursuite du développement de la filière solaire sur d\'autres sites du territoire.'],
    ['nom' => 'Modernisation du réseau', 'desc' => 'SCADA, compteurs à prépaiement, digitalisation des services et amélioration de l\'accès à l\'électricité.'],
];
?>

<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> En service · En développement · Futurs</div>
        <h1 style="font-size:var(--step-3);">Nos projets</h1>
        <p class="hero-lead">Seuls les projets dont l'existence est documentée sont présentés ici — aucune information n'est inventée.</p>
    </div>
</section>

<section class="section" id="en-service">
    <div class="container">
        <div class="section-head"><p class="eyebrow">Projets en service</p><h2>Déjà en fonctionnement</h2></div>
        <div class="grid grid-4">
            <?php $liste = $projetsParCategorie['en_service'] ?: $refServis; foreach ($liste as $p): ?>
                <div class="card hover-lift">
                    <span class="badge badge-service">En service</span>
                    <h3 style="margin-top:12px;"><?= e($p['nom']) ?></h3>
                    <p><?= e($p['desc'] ?? $p['description'] ?? '') ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="en-developpement">
    <div class="container">
        <div class="section-head"><p class="eyebrow">Projets en développement</p><h2>En cours de réalisation</h2></div>
        <div class="grid grid-3">
            <?php $liste = $projetsParCategorie['en_developpement'] ?: $refDeveloppement; foreach ($liste as $p): ?>
                <div class="card hover-lift" id="<?= isset($p['slug']) ? e($p['slug']) : (stripos($p['nom'] ?? '', 'sakaï 2') !== false ? 'sakai-2' : '') ?>">
                    <span class="badge badge-construction">En développement</span>
                    <h3 style="margin-top:12px;"><?= e($p['nom']) ?></h3>
                    <p><?= e($p['desc'] ?? $p['description'] ?? '') ?></p>
                    <?php if (!empty($p['puissance_objectif'])): ?><span class="tag">⚡ <?= e($p['puissance_objectif']) ?></span><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="futurs">
    <div class="container">
        <div class="section-head"><p class="eyebrow">Projets futurs</p><h2>À l'étude</h2></div>
        <?php if (empty($projetsParCategorie['futur'])): ?>
            <div class="alert alert-info">
                Aucun projet futur n'est, à ce jour, suffisamment documenté pour être présenté publiquement.
                Cette section sera mise à jour dès la validation de nouveaux projets par l'ENERCA.
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($projetsParCategorie['futur'] as $p): ?>
                    <div class="card">
                        <span class="badge badge-projet">Projet futur</span>
                        <h3 style="margin-top:12px;"><?= e($p['nom']) ?></h3>
                        <p><?= e($p['description'] ?? '') ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
