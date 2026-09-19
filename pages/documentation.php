<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "Documentation — ENERCA";
$pageDescription = "Bibliothèque numérique de l'ENERCA : rapports annuels, tarifs, procédures de branchement, appels d'offres et documents réglementaires.";

$categoriesLabels = [
    'rapport_annuel' => 'Rapports annuels',
    'tarifs' => 'Tarifs',
    'conditions_abonnement' => "Conditions d'abonnement",
    'procedure_branchement' => 'Procédures de branchement',
    'appel_offres' => "Appels d'offres",
    'communique' => 'Communiqués',
    'rapport_projet' => 'Rapports de projets',
    'reglementaire' => 'Documents réglementaires',
];
$catFiltre  = $_GET['categorie'] ?? '';
$recherche  = trim($_GET['q'] ?? '');

$documents = [];
try {
    $where = [];
    $params = [];
    if ($catFiltre && isset($categoriesLabels[$catFiltre])) { $where[] = 'categorie = ?'; $params[] = $catFiltre; }
    if ($recherche !== '') { $where[] = 'titre LIKE ?'; $params[] = "%$recherche%"; }
    $sql = "SELECT * FROM documents" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY date_publication DESC";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $documents = $stmt->fetchAll();
} catch (Throwable $e) { $documents = []; }

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Bibliothèque numérique</div>
        <h1 style="font-size:var(--step-3);">Documentation</h1>
        <p class="hero-lead">Rapports annuels, tarifs, procédures et documents réglementaires de l'ENERCA.</p>
    </div>
</section>

<section class="section" id="rapports">
    <div class="container">
        <form method="get" class="flex gap-8" style="flex-wrap:wrap;margin-bottom:28px;">
            <input type="search" name="q" class="form-control" style="max-width:320px;" placeholder="Rechercher un document…" value="<?= e($recherche) ?>">
            <select name="categorie" class="form-control" style="max-width:260px;">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categoriesLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $catFiltre === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filtrer</button>
        </form>

        <table class="data-table">
            <thead>
                <tr><th>Document</th><th>Catégorie</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (empty($documents)): ?>
                    <tr><td colspan="4">Aucun document disponible pour le moment.</td></tr>
                <?php else: foreach ($documents as $doc): ?>
                    <tr>
                        <td><strong><?= e($doc['titre']) ?></strong><br><span style="color:var(--gray-400);font-size:0.82rem;"><?= e($doc['description'] ?? '') ?></span></td>
                        <td><span class="tag"><?= e($categoriesLabels[$doc['categorie']] ?? $doc['categorie']) ?></span></td>
                        <td><?= $doc['date_publication'] ? date('d/m/Y', strtotime($doc['date_publication'])) : '—' ?></td>
                        <td><a href="<?= BASE_URL ?>/<?= e($doc['fichier']) ?>" class="btn btn-sm btn-ghost" download>Télécharger</a></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
