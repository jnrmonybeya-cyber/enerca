<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "L'électricité en chiffres — ENERCA";
$pageDescription = "Tableau de bord énergétique de l'ENERCA : production hydraulique, solaire et thermique.";
$extraHead = ['<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>'];

$production = null;
$historique = [];
try {
    $stmt = db()->query("SELECT * FROM donnees_production ORDER BY date_mesure DESC LIMIT 1");
    $production = $stmt->fetch() ?: null;

    $stmt2 = db()->query("SELECT * FROM donnees_production ORDER BY date_mesure ASC LIMIT 30");
    $historique = $stmt2->fetchAll();
} catch (Throwable $e) { /* base non initialisée */ }

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Tableau de bord énergétique</div>
        <h1 style="font-size:var(--step-3);">L'électricité en chiffres</h1>
        <p class="hero-lead">Répartition et évolution de la production d'électricité par filière — hydraulique, solaire, thermique.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$production): ?>
            <div class="alert alert-info">
                Aucune donnée de production n'est encore disponible. Cette page s'activera automatiquement
                dès que des mesures seront renseignées dans la table <code>donnees_production</code>.
            </div>
        <?php else: ?>
            <?php if ((int)$production['est_donnee_demo'] === 1): ?>
                <div class="demo-flag">⚠ Données de démonstration — ne reflètent pas la production réelle</div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <div class="dash-card">
                    <div class="kpi"><?= $production['production_hydraulique_mw'] !== null ? number_format((float)$production['production_hydraulique_mw'], 1) : '—' ?> <span class="unit">MW</span></div>
                    <div class="label">Production hydraulique</div>
                </div>
                <div class="dash-card">
                    <div class="kpi"><?= $production['production_solaire_mw'] !== null ? number_format((float)$production['production_solaire_mw'], 1) : '—' ?> <span class="unit">MW</span></div>
                    <div class="label">Production solaire</div>
                </div>
                <div class="dash-card">
                    <div class="kpi"><?= $production['production_thermique_mw'] !== null ? number_format((float)$production['production_thermique_mw'], 1) : '—' ?> <span class="unit">MW</span></div>
                    <div class="label">Production thermique</div>
                </div>
            </div>

            <div class="grid grid-2" style="gap:24px;">
                <div class="chart-card"><canvas id="chart-production" height="220"></canvas></div>
                <div class="chart-card"><canvas id="chart-history" height="220"></canvas></div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    window.ENERCA_PRODUCTION = <?= $production ? json_encode($production, JSON_UNESCAPED_UNICODE) : 'null' ?>;
    window.ENERCA_PRODUCTION_HISTORY = <?= json_encode($historique, JSON_UNESCAPED_UNICODE) ?>;
</script>

<!-- ============================================================ -->
<!-- TABLEAU : ÉVOLUTION DE LA PRODUCTION 2021-2026               -->
<!-- ============================================================ -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Données historiques</p>
            <h2>Évolution de la production d'électricité en Centrafrique (2021-2026)</h2>
            <p style="color:var(--text-muted);font-size:0.88rem;margin-top:4px;">
                Répartition par filière — hydraulique, thermique, solaire
                <span style="color:var(--gray-400);">(source : ENERCA, Banque mondiale, presse spécialisée)</span>
            </p>
        </div>

        <div class="evol-table-wrap">
            <table class="evol-table">
                <thead>
                    <tr>
                        <th>Indicateur</th>
                        <th>2021-2022</th>
                        <th>2023</th>
                        <th>2024</th>
                        <th>2025-2026</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="evol-label">Puissance installée totale</td>
                        <td>75 MW<br><span class="evol-note">(après Boali 2 bis + centrale thermique)</span></td>
                        <td>105 MW</td>
                        <td>105 MW + 40 MW solaire cumulés</td>
                        <td>Montée vers 65 MW solaire additionnels<br><span class="evol-note">(Sakaï 2)</span></td>
                    </tr>
                    <tr>
                        <td class="evol-label evol-hydro">Hydraulique<br><span class="evol-note">(Boali 1 et 2)</span></td>
                        <td>18,65 MW installés,<br>production quasi stable</td>
                        <td>Base historique inchangée</td>
                        <td>Base historique inchangée</td>
                        <td>Dysfonctionnements signalés à Boali 2<br><span class="evol-note">(janv. 2026)</span></td>
                    </tr>
                    <tr>
                        <td class="evol-label evol-thermo">Thermique</td>
                        <td>Nouvelle centrale mise en service à Bangui (2021)</td>
                        <td>Rôle en recul dans le mix</td>
                        <td>Rôle en recul dans le mix</td>
                        <td>Dépendance jugée à réduire<br><span class="evol-note">(coûts carburant)</span></td>
                    </tr>
                    <tr>
                        <td class="evol-label evol-solaire">Solaire</td>
                        <td>Essais concluants du champ de Sakaï</td>
                        <td>+40 MW (Sakaï 15 MW et Danzi 25 MW),<br>centrales hybrides à Berbérati et Bambari</td>
                        <td>40 MW cumulés en service</td>
                        <td>Sakaï 2 : 15 MW injectés (août 2026),<br>montée à 65 MW prévue</td>
                    </tr>
                    <tr>
                        <td class="evol-label">Électricité vendue</td>
                        <td><span class="evol-dash">—</span></td>
                        <td><span class="evol-dash">—</span></td>
                        <td>149 GWh</td>
                        <td>166,9 GWh (2025, soit +12%)</td>
                    </tr>
                    <tr>
                        <td class="evol-label">Taux d'accès à l'électricité</td>
                        <td><span class="evol-dash">—</span></td>
                        <td><span class="evol-dash">—</span></td>
                        <td>16,8%<br><span class="evol-note">(Banque mondiale)</span></td>
                        <td>~17%, objectif 50% d'ici 2030</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<style>
/* ---- Wrapper scroll horizontal sur mobile ---- */
.evol-table-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    border: 1px solid #c8d8c8;
}

/* ---- Table principale ---- */
.evol-table {
    width: 100%;
    border-collapse: collapse;
    font-size: clamp(0.82rem, 1.8vw, 0.95rem);
    min-width: 620px;
    background: #fff;
}

/* En-tête vert foncé comme sur l'image */
.evol-table thead tr {
    background: #2d5a2d;
    color: #ffffff;
}
.evol-table thead th {
    padding: clamp(10px, 2vw, 16px) clamp(12px, 2.5vw, 20px);
    text-align: left;
    font-weight: 700;
    font-size: clamp(0.82rem, 1.8vw, 0.92rem);
    border-right: 1px solid rgba(255,255,255,0.15);
    white-space: nowrap;
}
.evol-table thead th:last-child { border-right: none; }

/* Lignes */
.evol-table tbody tr {
    border-bottom: 1px solid #dce8dc;
    transition: background .15s;
}
.evol-table tbody tr:last-child { border-bottom: none; }
.evol-table tbody tr:hover { background: #f0f6f0; }

.evol-table tbody td {
    padding: clamp(10px, 2vw, 18px) clamp(12px, 2.5vw, 20px);
    vertical-align: top;
    border-right: 1px solid #dce8dc;
    color: var(--gray-800);
    line-height: 1.55;
}
.evol-table tbody td:last-child { border-right: none; }

/* Colonne indicateur */
.evol-label {
    font-weight: 700;
    color: #2d5a2d !important;
    background: #f4faf4;
    min-width: 150px;
}
.evol-hydro  { color: #1a4a7a !important; }
.evol-thermo { color: #7a3a1a !important; }
.evol-solaire { color: #7a6a00 !important; }

/* Note secondaire en italique */
.evol-note {
    display: block;
    font-size: 0.82em;
    color: var(--gray-400);
    font-weight: 400;
    font-style: italic;
    margin-top: 2px;
}

/* Tiret centré */
.evol-dash {
    color: var(--gray-400);
    font-size: 1.2em;
    display: block;
    text-align: center;
}

/* Alternance légère des lignes */
.evol-table tbody tr:nth-child(even) { background: #fafdf8; }
.evol-table tbody tr:nth-child(even):hover { background: #f0f6f0; }
</style>

<?php
$extraScripts = [BASE_URL . '/assets/js/dashboard.js'];
require_once __DIR__ . '/../includes/footer.php';
?>
