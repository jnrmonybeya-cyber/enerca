<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle       = "Nos infrastructures — ENERCA";
$pageDescription = "Les infrastructures énergétiques de l'ENERCA : Boali, Sakaï, Danzi, centrale thermique de Bangui et centres de province — 105,77 MW de puissance installée.";

$extraHead = [
    '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">',
];

$uploadBase = BASE_URL . '/assets/uploads/infrastructures/';

/* ---------- Définition des types ----------------------------------- */
$typesDef = [
    'hydroelectrique'  => ['label' => 'Hydroélectricité',        'emoji' => '💧', 'couleur' => '#1a4a7a'],
    'solaire'          => ['label' => 'Solaire',                  'emoji' => '☀️', 'couleur' => '#b45309'],
    'solaire_stockage' => ['label' => 'Solaire &amp; stockage',  'emoji' => '🔋', 'couleur' => '#166534'],
    'thermique'        => ['label' => 'Thermique',                'emoji' => '🔥', 'couleur' => '#9a3412'],
    'reseau'           => ['label' => 'Réseau',                   'emoji' => '🔌', 'couleur' => '#374151'],
    'centre_province'  => ['label' => 'Centre de province',       'emoji' => '🏙️', 'couleur' => '#6b21a8'],
    'barrage'          => ['label' => 'Barrage',                   'emoji' => '🌊', 'couleur' => '#0369a1'],
];

$statusLabels = [
    'en_service'      => ['En service',        'badge-service'],
    'en_construction' => ['En construction',   'badge-construction'],
    'en_projet'       => ['En projet',         'badge-projet'],
    'a_confirmer'     => ['Statut à confirmer','badge-confirm'],
];

/* ---------- Infrastructures + galerie ------------------------------ */
$infrastructures = [];
try {
    $infrastructures = db()->query("SELECT * FROM infrastructures ORDER BY nom ASC")->fetchAll();
} catch (Throwable $e) { $infrastructures = []; }

$galeries = [];
if (!empty($infrastructures)) {
    try {
        $ids  = implode(',', array_map('intval', array_column($infrastructures, 'id')));
        $rows = db()->query(
            "SELECT id, infra_id, fichier, legende, ordre
               FROM infrastructure_photos
              WHERE infra_id IN ($ids)
              ORDER BY infra_id, ordre ASC"
        )->fetchAll();
        foreach ($rows as $r) {
            $galeries[(int)$r['infra_id']][] = [
                'id'      => (int)$r['id'],
                'fichier' => $r['fichier'],
                'legende' => $r['legende'],
                'ordre'   => (int)$r['ordre'],
            ];
        }
    } catch (Throwable $e) {}
}

/* ---------- Lignes de transport ------------------------------------ */
$lignesTransport = [];
try {
    $lignesTransport = db()->query(
        "SELECT * FROM infra_transport ORDER BY ordre ASC"
    )->fetchAll();
} catch (Throwable $e) { $lignesTransport = []; }

/* ---------- Coordonnées de référence ------------------------------- */
$coordsRef = [
    'boali-1'                  => [4.833, 18.117],
    'boali-2'                  => [4.835, 18.120],
    'boali-2-bis'              => [4.837, 18.122],
    'sakai-1'                  => [4.55,  18.45],
    'sakai-2'                  => [4.55,  18.46],
    'danzi'                    => [4.60,  18.55],
    'centrale-thermique-bangui'=> [4.361, 18.555],
];

/* ---------- Répartition par type + JSON Leaflet -------------------- */
$parType    = array_fill_keys(array_keys($typesDef), []);
$infrasJson = [];

foreach ($infrastructures as &$infra) {
    if (empty($infra['latitude']) && isset($coordsRef[$infra['slug']])) {
        $infra['latitude']  = $coordsRef[$infra['slug']][0];
        $infra['longitude'] = $coordsRef[$infra['slug']][1];
    }
    $infra['galerie'] = array_values($galeries[(int)$infra['id']] ?? []);

    $types = [$infra['type']];
    if (!empty($infra['types_supplementaires'])) {
        $extra = is_string($infra['types_supplementaires'])
            ? (json_decode($infra['types_supplementaires'], true) ?? [])
            : ($infra['types_supplementaires'] ?? []);
        if (is_array($extra)) {
            $types = array_unique(array_merge($types, array_filter($extra)));
        }
    }
    $types = array_values(array_filter($types, fn($t) => isset($typesDef[$t])));
    if (empty($types)) $types = [$infra['type']];
    $infra['_types']   = $types;
    $infra['_hybride'] = count($types) > 1;

    foreach ($types as $t) {
        if (isset($parType[$t])) $parType[$t][] = $infra;
    }

    $infrasJson[] = [
        'id'                     => (int)$infra['id'],
        'nom'                    => (string)($infra['nom'] ?? ''),
        'slug'                   => (string)($infra['slug'] ?? ''),
        'type'                   => (string)($infra['type'] ?? ''),
        'tous_types'             => $types,
        'puissance_libelle'      => (string)($infra['puissance_libelle'] ?? ''),
        'puissance_installee_mw' => $infra['puissance_installee_mw'] ? (float)$infra['puissance_installee_mw'] : null,
        'puissance_disponible_mw'=> $infra['puissance_disponible_mw'] ? (float)$infra['puissance_disponible_mw'] : null,
        'nb_groupes'             => $infra['nb_groupes'] ? (int)$infra['nb_groupes'] : null,
        'details_techniques'     => (string)($infra['details_techniques'] ?? ''),
        'details_barrage'        => (string)($infra['details_barrage'] ?? ''),
        'interconnexions'        => (string)($infra['interconnexions'] ?? ''),
        'localisation'           => (string)($infra['localisation'] ?? ''),
        'statut'                 => (string)($infra['statut'] ?? ''),
        'description'            => (string)($infra['description'] ?? ''),
        'latitude'               => $infra['latitude']  ? (float)$infra['latitude']  : null,
        'longitude'              => $infra['longitude'] ? (float)$infra['longitude'] : null,
        'date_mise_en_service'   => (string)($infra['date_mise_en_service'] ?? ''),
        'photo_principale'       => (string)($infra['photo_principale'] ?? ''),
        'galerie'                => $infra['galerie'],
    ];
}
unset($infra);

$typesActifs = array_filter($parType, fn($l) => !empty($l));
$premierType = array_key_first($typesActifs) ?? '';

/* ---------- Calculs mix énergétique -------------------------------- */
$mixTotal    = 105.77;
$mixHydro    = 29.75;
$mixSolaire  = 42.00;  // MWc
$mixThermique= 34.024;

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ================================================================ -->
<!--  HERO                                                             -->
<!-- ================================================================ -->
<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div>
            <div class="hero-eyebrow"><span class="dot"></span> Carte interactive</div>
            <h1 style="font-size:var(--step-3);">Nos infrastructures</h1>
            <p class="hero-lead">105,77 MW de puissance installée — Boali, Sakaï, Danzi, Bangui et les centres de province : le réseau énergétique de la République centrafricaine.</p>
        </div>
    </div>
</section>

<!-- ================================================================ -->
<!--  BANNIÈRE MIX ÉNERGÉTIQUE                                        -->
<!-- ================================================================ -->
<section class="mix-energetique">
    <div class="container">
        <div class="mix-grid">
            <div class="mix-item mix-total">
                <div class="mix-value"><span class="count-up" data-count-to="105.77">105,77</span></div>
                <div class="mix-label">MW installés au total</div>
                <div class="mix-sub">Mix énergétique national</div>
            </div>
            <div class="mix-item mix-hydro">
                <div class="mix-emoji">💧</div>
                <div class="mix-value"><span class="count-up" data-count-to="29.75">29,75</span><span class="mix-unit">MW</span></div>
                <div class="mix-label">Hydroélectricité</div>
                <div class="mix-bar"><div class="mix-bar-fill" style="width:<?= round($mixHydro/$mixTotal*100) ?>%"></div></div>
                <div class="mix-sub"><?= round($mixHydro/$mixTotal*100) ?>% du mix</div>
            </div>
            <div class="mix-item mix-solaire">
                <div class="mix-emoji">☀️</div>
                <div class="mix-value"><span class="count-up" data-count-to="42">42</span><span class="mix-unit">MWc</span></div>
                <div class="mix-label">Solaire photovoltaïque</div>
                <div class="mix-bar"><div class="mix-bar-fill" style="width:<?= round($mixSolaire/$mixTotal*100) ?>%"></div></div>
                <div class="mix-sub"><?= round($mixSolaire/$mixTotal*100) ?>% du mix · 37 MWh stockage</div>
            </div>
            <div class="mix-item mix-thermique">
                <div class="mix-emoji">🔥</div>
                <div class="mix-value"><span class="count-up" data-count-to="34.024">34,024</span><span class="mix-unit">MW</span></div>
                <div class="mix-label">Thermique diesel</div>
                <div class="mix-bar"><div class="mix-bar-fill" style="width:<?= round($mixThermique/$mixTotal*100) ?>%"></div></div>
                <div class="mix-sub"><?= round($mixThermique/$mixTotal*100) ?>% du mix</div>
            </div>
        </div>
    </div>
</section>

<!-- ================================================================ -->
<!--  CARTE + FILTRES                                                  -->
<!-- ================================================================ -->
<section class="section" style="padding-bottom:0;">
    <div class="container">
        <div class="map-layout">
            <aside class="map-filters">
                <h4>Filtrer par type</h4>
                <button type="button" class="filter-chip active" data-map-filter="all">Toutes les infrastructures</button>
                <?php foreach ($typesDef as $tk => $tv): ?>
                <button type="button" class="filter-chip" data-map-filter="<?= $tk ?>">
                    <?= $tv['emoji'] ?> <?= $tv['label'] ?>
                </button>
                <?php endforeach; ?>
                <div class="alert alert-info" style="margin-top:20px;font-size:0.82rem;">
                    Cliquez sur un marqueur pour voir la fiche complète avec photos et données techniques.
                </div>
            </aside>
            <div id="infra-map"></div>
        </div>
    </div>
</section>

<!-- ================================================================ -->
<!--  NAVIGATION PAR TYPE                                             -->
<!-- ================================================================ -->
<nav class="infra-type-nav" aria-label="Types d'infrastructure">
    <?php foreach ($typesActifs as $tk => $liste):
        $isFirst = ($tk === $premierType); ?>
    <button class="infra-type-tab <?= $isFirst ? 'active' : '' ?>"
            data-infra-type="<?= $tk ?>">
        <?= $typesDef[$tk]['emoji'] ?> <?= $typesDef[$tk]['label'] ?>
        <span class="infra-type-count"><?= count($liste) ?></span>
    </button>
    <?php endforeach; ?>
</nav>

<!-- ================================================================ -->
<!--  FICHES PAR TYPE                                                  -->
<!-- ================================================================ -->
<section class="section">
    <div class="container">

        <div class="section-head">
            <p class="eyebrow">Fiches techniques</p>
            <h2>Les sites en détail</h2>
        </div>

        <?php if (empty($typesActifs)): ?>
            <div class="alert alert-info">Les fiches techniques seront affichées ici dès l'initialisation de la base de données.</div>
        <?php else: ?>

        <?php foreach ($typesActifs as $tk => $liste):
            $isFirst = ($tk === $premierType);
            $blockId = 'infra-type-' . $tk; ?>
        <div class="infra-type-block" id="<?= $blockId ?>"
             <?= $isFirst ? '' : 'style="display:none;"' ?>>

            <div class="infra-block-header">
                <span class="infra-block-icon"><?= $typesDef[$tk]['emoji'] ?></span>
                <div>
                    <h3 class="infra-block-title" style="color:<?= $typesDef[$tk]['couleur'] ?>;">
                        <?= $typesDef[$tk]['label'] ?>
                    </h3>
                    <p class="infra-block-sub">
                        <?= count($liste) ?> site<?= count($liste) > 1 ? 's' : '' ?> —
                        <?php
                        $pwTot = array_sum(array_column($liste, 'puissance_disponible_mw'));
                        if ($pwTot > 0): ?>
                            <strong><?= number_format($pwTot, 2, ',', ' ') ?> MW disponibles</strong>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="grid grid-3">
                <?php foreach ($liste as $infra):
                    [$sLabel, $sCls] = $statusLabels[$infra['statut']] ?? ['—', 'badge-confirm'];
                    $hasPhoto = !empty($infra['photo_principale']);
                    $pwInst   = $infra['puissance_installee_mw']   ? (float)$infra['puissance_installee_mw']  : null;
                    $pwDispo  = $infra['puissance_disponible_mw']   ? (float)$infra['puissance_disponible_mw'] : null;
                ?>
                <div class="card infra-card hover-lift"
                     data-infra-id="<?= (int)$infra['id'] ?>"
                     tabindex="0" role="button"
                     aria-label="Voir la fiche de <?= e($infra['nom']) ?>">

                    <div class="infra-card-thumb">
                        <?php if ($hasPhoto): ?>
                            <img src="<?= $uploadBase . e($infra['photo_principale']) ?>"
                                 alt="Photo de <?= e($infra['nom']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="infra-card-thumb-placeholder"
                                 style="background:<?= $typesDef[$tk]['couleur'] ?>18;font-size:2.5rem;">
                                <?= $typesDef[$tk]['emoji'] ?>
                            </div>
                        <?php endif; ?>
                        <span class="infra-card-badge badge <?= $sCls ?>"><?= e($sLabel) ?></span>
                        <?php if ($infra['_hybride']): ?>
                            <span class="infra-hybride-badge">Hybride</span>
                        <?php endif; ?>
                    </div>

                    <div class="infra-card-body">
                        <h3><?= e($infra['nom']) ?></h3>

                        <div class="infra-card-types">
                            <?php foreach ($infra['_types'] as $t):
                                if (!isset($typesDef[$t])) continue; ?>
                            <span class="infra-type-pill"
                                  style="border-color:<?= $typesDef[$t]['couleur'] ?>;color:<?= $typesDef[$t]['couleur'] ?>;">
                                <?= $typesDef[$t]['emoji'] ?> <?= $typesDef[$t]['label'] ?>
                            </span>
                            <?php endforeach; ?>
                        </div>

                        <!-- Puissances -->
                        <?php if ($pwDispo || $pwInst): ?>
                        <div class="infra-card-pw-grid">
                            <?php if ($pwDispo): ?>
                            <div class="infra-pw-box infra-pw-dispo">
                                <span class="infra-pw-val"><?= number_format($pwDispo, 2, ',', ' ') ?></span>
                                <span class="infra-pw-unit">MW dispo.</span>
                            </div>
                            <?php endif; ?>
                            <?php if ($pwInst): ?>
                            <div class="infra-pw-box infra-pw-inst">
                                <span class="infra-pw-val"><?= number_format($pwInst, 2, ',', ' ') ?></span>
                                <span class="infra-pw-unit">MW inst.</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php elseif (!empty($infra['puissance_libelle'])): ?>
                            <p class="infra-card-power">⚡ <?= e($infra['puissance_libelle']) ?></p>
                        <?php endif; ?>

                        <?php if ($infra['nb_groupes']): ?>
                            <p class="infra-card-groups">⚙️ <?= (int)$infra['nb_groupes'] ?> groupe<?= $infra['nb_groupes'] > 1 ? 's' : '' ?></p>
                        <?php endif; ?>
                        <?php if (!empty($infra['localisation'])): ?>
                            <p class="infra-card-loc">📍 <?= e($infra['localisation']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($infra['galerie'])): ?>
                            <p class="infra-card-gallery-count">
                                🖼 <?= count($infra['galerie']) ?> photo<?= count($infra['galerie']) > 1 ? 's' : '' ?> dans la galerie
                            </p>
                        <?php endif; ?>

                        <button class="btn btn-ghost btn-sm infra-voir-fiche"
                                data-infra-id="<?= (int)$infra['id'] ?>"
                                style="margin-top:12px;width:100%;text-align:center;">
                            Voir la fiche →
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</section>

<!-- ================================================================ -->
<!--  RÉSEAU DE TRANSPORT                                             -->
<!-- ================================================================ -->
<section class="section section-alt" id="transport">
    <div class="container">
        <div class="section-head" data-scroll>
            <p class="eyebrow">Réseau de transport</p>
            <h2>Lignes haute tension &amp; interconnexions</h2>
            <p style="max-width:60ch;color:var(--text-muted);">
                6 lignes haute tension (63 – 110 kV) relient les centrales aux sous-stations de Bangui.
                Capacité de transit maximale : de 15 MW (lignes 1955) à 65 MW (lignes récentes).
            </p>
        </div>

        <?php
        $htLignes = array_filter($lignesTransport, fn($l) => $l['type_ligne'] === 'haute_tension');
        $intercos  = array_filter($lignesTransport, fn($l) => $l['type_ligne'] === 'interconnexion');
        ?>

        <?php if (!empty($htLignes)): ?>
        <h3 class="transport-subtitle" data-scroll>⚡ Lignes haute tension</h3>
        <div class="transport-table-wrap" data-scroll>
            <table class="transport-table">
                <thead>
                    <tr>
                        <th>Ligne</th>
                        <th>Tension</th>
                        <th>Capacité max</th>
                        <th>Mise en service</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($htLignes as $l):
                    [$sLbl, $sCls] = $statusLabels[$l['statut']] ?? ['—','badge-confirm']; ?>
                    <tr>
                        <td><strong><?= e($l['libelle']) ?></strong></td>
                        <td><?= $l['tension_kv'] ? '<span class="transport-kv">' . number_format($l['tension_kv'], 0) . ' kV</span>' : '—' ?></td>
                        <td><?= $l['capacite_mw'] ? number_format($l['capacite_mw'], 0) . ' MW' : '—' ?></td>
                        <td><?= $l['annee_construction'] ?? '—' ?></td>
                        <td><span class="badge <?= $sCls ?>" style="font-size:.72rem;"><?= e($sLbl) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if (!empty($intercos)): ?>
        <h3 class="transport-subtitle" data-scroll style="margin-top:40px;">🌍 Interconnexions régionales (RCA–RDC)</h3>
        <div class="interco-grid" data-scroll>
            <?php foreach ($intercos as $ic):
                $isImport = str_contains(strtolower($ic['libelle']), 'import');
            ?>
            <div class="interco-card">
                <div class="interco-icon"><?= $isImport ? '⬇️' : '⬆️' ?></div>
                <div class="interco-info">
                    <strong><?= e($ic['libelle']) ?></strong>
                    <span class="interco-sub">
                        <?= $ic['tension_kv'] ? number_format($ic['tension_kv'], 0) . ' kV' : '' ?>
                        <?= $ic['capacite_mw'] ? ' · ' . number_format($ic['capacite_mw'], 2, ',', ' ') . ' MW' : '' ?>
                    </span>
                </div>
                <?php if ($ic['description']): ?>
                    <p class="interco-desc"><?= e($ic['description']) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (empty($htLignes) && empty($intercos)): ?>
        <!-- Fallback statique si table non encore migrée -->
        <div class="transport-table-wrap" data-scroll>
            <table class="transport-table">
                <thead><tr><th>Ligne</th><th>Tension</th><th>Capacité max</th><th>Mise en service</th></tr></thead>
                <tbody>
                    <tr><td><strong>Boali 1 → Sous-Station A (Bangui)</strong></td><td><span class="transport-kv">110 kV</span></td><td>15 MW</td><td>1955</td></tr>
                    <tr><td><strong>Boali 2 → Sous-Station B (Bangui)</strong></td><td><span class="transport-kv">63 kV</span></td><td>65 MW</td><td>—</td></tr>
                    <tr><td><strong>Danzi → Sous-Station A (Bangui)</strong></td><td><span class="transport-kv">63 kV</span></td><td>35 MW</td><td>—</td></tr>
                    <tr><td><strong>Sakaï → Sous-Station A (Bangui)</strong></td><td><span class="transport-kv">63 kV</span></td><td>50 MW</td><td>—</td></tr>
                </tbody>
            </table>
        </div>
        <div class="interco-grid" style="margin-top:32px;" data-scroll>
            <div class="interco-card"><div class="interco-icon">⬇️</div><div class="interco-info"><strong>Importation RDC (Mobayi)</strong><span class="interco-sub">15 kV · 0,15 MW</span></div></div>
            <div class="interco-card"><div class="interco-icon">⬆️</div><div class="interco-info"><strong>Exportation vers Zongo (RDC)</strong><span class="interco-sub">15 kV · 1,50 MW — depuis le poste Sofitel</span></div></div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ================================================================ -->
<!--  MODAL DÉTAIL INFRASTRUCTURE                                      -->
<!-- ================================================================ -->
<div id="infraModal" class="infra-modal-overlay" role="dialog" aria-modal="true"
     aria-labelledby="modalTitle" hidden>
    <div class="infra-modal-box">
        <button class="infra-modal-close" id="modalClose" aria-label="Fermer">✕</button>
        <div class="infra-modal-media" id="modalMedia"></div>
        <div class="infra-modal-content">
            <div class="infra-modal-header">
                <span class="badge" id="modalBadge"></span>
                <h2 id="modalTitle" style="margin:8px 0 4px;"></h2>
                <p  id="modalType"  style="color:var(--gray-600);margin:0;font-size:.95rem;"></p>
            </div>

            <!-- Puissances en évidence -->
            <div id="modalPuissances" style="display:none;margin:16px 0;"></div>

            <dl id="modalMeta" class="infra-modal-meta"></dl>
            <div id="modalDesc" style="margin-top:16px;line-height:1.7;color:var(--gray-800);"></div>

            <!-- Données techniques -->
            <div id="modalTechnique" style="display:none;margin-top:20px;"></div>

            <!-- Barrage -->
            <div id="modalBarrage" style="display:none;margin-top:16px;"></div>

            <div id="modalGallery" class="infra-modal-gallery"></div>
        </div>
    </div>
</div>

<!-- ================================================================ -->
<!--  STYLES                                                           -->
<!-- ================================================================ -->
<style>
/* ---- Mix énergétique ---- */
.mix-energetique {
    background: var(--blue-900);
    padding: 40px 0;
}
.mix-grid {
    display: grid;
    grid-template-columns: 1.2fr repeat(3, 1fr);
    gap: 24px;
    align-items: center;
}
.mix-item {
    color: var(--white);
    text-align: center;
}
.mix-total { border-right: 1px solid rgba(255,255,255,.12); padding-right: 24px; }
.mix-total .mix-value {
    font-family: var(--font-data);
    font-size: clamp(2rem, 1.2rem + 3vw, 3.5rem);
    font-weight: 700;
    color: var(--gold-400);
    line-height: 1;
}
.mix-total .mix-label { font-size: .95rem; font-weight: 600; margin-top: 6px; }
.mix-total .mix-sub   { font-size: .78rem; color: rgba(255,255,255,.5); margin-top: 2px; }

.mix-emoji  { font-size: 1.6rem; margin-bottom: 6px; }
.mix-value  { font-family: var(--font-data); font-size: 1.6rem; font-weight: 700; line-height: 1; }
.mix-unit   { font-size: .6em; color: var(--gold-400); margin-left: 3px; }
.mix-label  { font-size: .82rem; font-weight: 600; margin-top: 4px; }
.mix-sub    { font-size: .72rem; color: rgba(255,255,255,.5); margin-top: 2px; }
.mix-bar    { background: rgba(255,255,255,.12); border-radius: 4px; height: 4px; margin: 8px auto; max-width: 120px; }
.mix-bar-fill { height: 100%; background: var(--gold-400); border-radius: 4px; }

@media (max-width: 640px) {
    .mix-grid { grid-template-columns: 1fr 1fr; }
    .mix-total { border-right: none; border-bottom: 1px solid rgba(255,255,255,.12); padding: 0 0 20px; }
}

/* ---- Onglets navigation par type ---- */
.infra-type-nav {
    display: flex; gap: 0;
    border-bottom: 2px solid var(--border);
    background: var(--white);
    position: sticky; top: 0; z-index: 10;
    padding: 0 max(1rem, calc((100vw - 1200px) / 2));
    overflow-x: auto; scrollbar-width: none;
}
.infra-type-nav::-webkit-scrollbar { display: none; }
.infra-type-tab {
    flex-shrink: 0; padding: 14px 20px;
    font-weight: 600; font-size: 0.9rem;
    color: var(--text-muted);
    border-bottom: 3px solid transparent; margin-bottom: -2px;
    background: none; border-top: none; border-left: none; border-right: none;
    cursor: pointer; white-space: nowrap;
    display: inline-flex; align-items: center; gap: 6px;
    transition: color .18s, border-color .18s;
}
.infra-type-tab:hover,
.infra-type-tab.active { color: var(--blue-700); border-bottom-color: var(--blue-700); }
.infra-type-count {
    background: var(--gray-100); color: var(--text-muted);
    border-radius: 100px; font-size: .72rem; padding: 1px 7px;
    font-family: var(--font-data); transition: background .18s, color .18s;
}
.infra-type-tab.active .infra-type-count,
.infra-type-tab:hover  .infra-type-count { background: #dbeafe; color: var(--blue-700); }

/* ---- En-tête de bloc type ---- */
.infra-block-header {
    display: flex; align-items: center; gap: 16px;
    padding: 18px 22px;
    background: var(--gray-50); border: 1px solid var(--border);
    border-radius: var(--radius-md); margin-bottom: 28px;
}
.infra-block-icon  { font-size: 2rem; line-height: 1; }
.infra-block-title { margin: 0 0 2px; font-size: 1.05rem; }
.infra-block-sub   { margin: 0; font-size: .82rem; color: var(--text-muted); }

/* ---- Carte infrastructure ---- */
.infra-card-thumb {
    position: relative; aspect-ratio: 16/9;
    overflow: hidden; border-radius: var(--radius-md) var(--radius-md) 0 0;
    background: var(--gray-100);
}
.infra-card-thumb img { width:100%;height:100%;object-fit:cover;transition:transform .3s;display:block; }
.infra-card:hover .infra-card-thumb img { transform: scale(1.04); }
.infra-card-thumb-placeholder { width:100%;height:100%;display:flex;align-items:center;justify-content:center; }
.infra-card-badge { position:absolute;top:10px;left:10px;font-size:.73rem; }
.infra-hybride-badge {
    position:absolute;top:10px;right:10px;
    background:var(--blue-700);color:#fff;
    font-size:.7rem;font-weight:700;padding:3px 8px;border-radius:100px;
}
.infra-card-body {
    padding: clamp(14px,3vw,20px);
    display: flex; flex-direction: column; gap: 6px;
}
.infra-card-body h3 { margin:0;font-size:1rem;color:var(--blue-800); }
.infra-card-types   { display:flex;flex-wrap:wrap;gap:5px;margin-top:2px; }
.infra-type-pill {
    border: 1.5px solid; border-radius: 100px;
    padding: 2px 9px; font-size: .72rem; font-weight: 600; background: transparent;
}

/* Puissances en 2 colonnes */
.infra-card-pw-grid {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 8px; margin: 4px 0;
}
.infra-pw-box {
    border-radius: var(--radius-sm);
    padding: 8px 10px; text-align: center;
    display: flex; flex-direction: column; gap: 1px;
}
.infra-pw-dispo { background: #eff6ff; border: 1px solid #bfdbfe; }
.infra-pw-inst  { background: var(--gray-50); border: 1px solid var(--border); }
.infra-pw-val   { font-family: var(--font-data); font-weight: 700; font-size: 1.05rem; color: var(--blue-800); }
.infra-pw-unit  { font-size: .68rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }

.infra-card-groups        { margin:0;font-size:.82rem;color:var(--text-muted); }
.infra-card-power         { margin:0;font-size:.85rem;font-weight:700;color:var(--blue-700); }
.infra-card-loc           { margin:0;font-size:.82rem;color:var(--text-muted); }
.infra-card-gallery-count { margin:0;font-size:.78rem;color:var(--gray-400); }

/* ---- Section transport ---- */
.transport-subtitle {
    font-size: 1rem; font-weight: 700; color: var(--blue-800);
    margin: 0 0 16px;
    display: flex; align-items: center; gap: 8px;
}
.transport-table-wrap { overflow-x: auto; border-radius: var(--radius-md); border: 1px solid var(--border); }
.transport-table {
    width: 100%; border-collapse: collapse;
    font-size: .88rem;
}
.transport-table th {
    background: var(--blue-900); color: rgba(255,255,255,.85);
    padding: 12px 16px; font-size: .78rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .05em; text-align: left;
    white-space: nowrap;
}
.transport-table td {
    padding: 11px 16px; border-bottom: 1px solid var(--border);
    color: var(--text-main); white-space: nowrap;
}
.transport-table tr:last-child td { border-bottom: none; }
.transport-table tr:hover td { background: var(--gray-50); }
.transport-kv {
    background: #eff6ff; color: var(--blue-700);
    font-family: var(--font-data); font-weight: 700;
    padding: 2px 8px; border-radius: 100px; font-size: .8rem;
}
.interco-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px,1fr)); gap: 16px; }
.interco-card {
    background: var(--white); border: 1px solid var(--border);
    border-radius: var(--radius-md); padding: 18px 20px;
    display: flex; align-items: flex-start; gap: 14px;
    box-shadow: 0 2px 8px rgba(6,28,51,.05);
}
.interco-icon  { font-size: 1.6rem; line-height: 1; flex-shrink: 0; }
.interco-info  { display: flex; flex-direction: column; gap: 3px; }
.interco-info strong { font-size: .92rem; color: var(--blue-800); }
.interco-sub   { font-size: .78rem; color: var(--text-muted); font-family: var(--font-data); }
.interco-desc  { margin: 6px 0 0; font-size: .8rem; color: var(--gray-500); }

/* ---- Modal ---- */
.infra-modal-overlay {
    position:fixed;inset:0;z-index:9000;
    background:rgba(6,28,51,.65);
    display:flex;align-items:center;justify-content:center;
    padding:24px;backdrop-filter:blur(4px);
}
.infra-modal-overlay[hidden] { display:none; }
.infra-modal-box {
    background:var(--white);border-radius:var(--radius-lg);
    max-width:760px;width:100%;max-height:90vh;
    overflow-y:auto;position:relative;
    box-shadow:0 24px 64px rgba(6,28,51,.35);
    animation:fadeIn .2s ease;
}
.infra-modal-close {
    position:sticky;top:12px;float:right;
    margin:12px 12px 0 0;
    background:var(--gray-100);border:none;border-radius:50%;
    width:34px;height:34px;cursor:pointer;font-size:.95rem;
    display:flex;align-items:center;justify-content:center;
    z-index:1;transition:background .15s;
}
.infra-modal-close:hover { background:var(--gray-200); }
.infra-modal-media { width:100%; }
.infra-modal-main-photo {
    width:100%;max-height:340px;object-fit:cover;
    border-radius:var(--radius-lg) var(--radius-lg) 0 0;display:block;
}
.infra-modal-no-photo {
    height:160px;background:var(--gray-50);
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    gap:8px;color:var(--gray-400);
    border-radius:var(--radius-lg) var(--radius-lg) 0 0;
}
.infra-modal-content { padding:clamp(20px,4vw,32px); }
.infra-modal-header  { margin-bottom:16px; }
/* Bloc puissances modal */
.modal-pw-row {
    display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));
    gap:10px;margin:16px 0;
}
.modal-pw-box {
    border-radius:var(--radius-md);padding:14px;text-align:center;
}
.modal-pw-box.dispo { background:#eff6ff;border:1px solid #bfdbfe; }
.modal-pw-box.inst  { background:#f0fdf4;border:1px solid #bbf7d0; }
.modal-pw-box.groupes { background:var(--gray-50);border:1px solid var(--border); }
.modal-pw-box .val  { font-family:var(--font-data);font-size:1.4rem;font-weight:700;color:var(--blue-800);display:block; }
.modal-pw-box .lbl  { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-top:2px;display:block; }
/* Bloc techniques modal */
.modal-technique-box {
    background:var(--gray-50);border:1px solid var(--border);
    border-radius:var(--radius-md);padding:16px 18px;margin-top:12px;
}
.modal-technique-box h5 {
    margin:0 0 8px;font-size:.78rem;font-weight:700;
    text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);
}
.modal-technique-box p { margin:0;font-size:.88rem;line-height:1.65;color:var(--text-main); }
/* Bloc barrage modal */
.modal-barrage-box {
    background:#f0f9ff;border:1px solid #bae6fd;
    border-radius:var(--radius-md);padding:16px 18px;
    display:flex;gap:12px;align-items:flex-start;
}
.modal-barrage-icon { font-size:1.5rem;line-height:1;flex-shrink:0; }
.modal-barrage-box h5 { margin:0 0 6px;font-size:.82rem;font-weight:700;color:#0369a1; }
.modal-barrage-box p  { margin:0;font-size:.85rem;line-height:1.6;color:#0c4a6e; }
/* Méta grille */
.infra-modal-meta {
    display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));
    gap:10px;background:var(--gray-50);border-radius:var(--radius-md);padding:16px;margin:0;
}
.infra-modal-meta .meta-row { display:contents; }
.infra-modal-meta dt {
    font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;
    color:var(--text-muted);grid-column:1;
}
.infra-modal-meta dd { margin:0;font-size:.92rem;color:var(--text-main); }
/* Galerie */
.infra-modal-gallery  { margin-top:20px; }
.infra-modal-thumbs   { display:flex;flex-wrap:wrap;gap:8px;margin-top:10px; }
.infra-thumb-btn {
    border:2px solid transparent;border-radius:var(--radius-sm);
    padding:0;background:none;cursor:pointer;overflow:hidden;
    transition:border-color .15s,transform .15s;
}
.infra-thumb-btn:hover { border-color:var(--blue-500);transform:scale(1.04); }
.infra-thumb-btn img   { width:90px;height:68px;object-fit:cover;display:block; }
.infra-modal-photo-leg { font-size:.82rem;color:var(--gray-500);margin:6px 0 0;text-align:center; }
</style>

<!-- ================================================================ -->
<!--  DONNÉES JSON + SCRIPTS                                          -->
<!-- ================================================================ -->
<script>
window.ENERCA_INFRASTRUCTURES = <?= json_encode($infrasJson, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
window.ENERCA_UPLOAD_BASE     = <?= json_encode($uploadBase) ?>;
window.ENERCA_STATUS_LABELS   = <?= json_encode(array_map(fn($v) => $v[0], $statusLabels)) ?>;
window.ENERCA_STATUS_CLASSES  = <?= json_encode(array_map(fn($v) => $v[1], $statusLabels)) ?>;
window.ENERCA_TYPE_LABELS     = <?= json_encode(array_map(fn($v) => $v['emoji'] . ' ' . html_entity_decode($v['label']), $typesDef)) ?>;

/* ---- Onglets par type ---- */
(function () {
    var tabs   = document.querySelectorAll('.infra-type-tab');
    var blocks = document.querySelectorAll('.infra-type-block');
    if (!tabs.length) return;
    tabs.forEach(function (btn) {
        btn.addEventListener('click', function () {
            tabs.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            var cible = btn.dataset.infraType;
            blocks.forEach(function (bl) {
                bl.style.display = bl.id === 'infra-type-' + cible ? '' : 'none';
            });
        });
    });
}());

/* ---- Bouton "Voir la fiche" ---- */
document.addEventListener('click', function (e) {
    var btn  = e.target.closest('.infra-voir-fiche');
    var card = e.target.closest('.infra-card');
    var id   = null;
    if (btn)  { e.stopPropagation(); id = parseInt(btn.dataset.infraId); }
    else if (card && !e.target.closest('.infra-voir-fiche')) { id = parseInt(card.dataset.infraId); }
    if (id) ouvrirModal(id);
});
</script>

<?php
$extraScripts = [
    'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
    BASE_URL . '/assets/js/map.js',
];
require_once __DIR__ . '/../includes/footer.php';
?>
