<?php
/**
 * ENERCA — Gabarit admin (haut de page)
 * Attend : $pageTitle, $activeMenu (clé du menu actif), $adminCourant (via inc_auth_admin.php)
 */
$activeMenu = $activeMenu ?? '';

/*
 * Menu dynamique selon le rôle :
 *  - redacteur   : tout le contenu éditorial + messages (pas les utilisateurs)
 *  - admin       : tout sauf la page historique
 *  - super_admin : tout, y compris Historique
 *
 * Note : Signalements retiré (plus de clients).
 */
$roleConnecte = $adminCourant['role'] ?? 'redacteur';

/* ── Entrées communes à tous les rôles (y compris rédacteur) ── */
$menuCommun = [
    'dashboard'        => ['label' => 'Tableau de bord',        'icon' => '📊', 'href' => '/admin/dashboard.php'],
    'messages'         => ['label' => 'Messages de contact',     'icon' => '✉️',  'href' => '/admin/messages.php'],
    'gouvernance'      => ['label' => 'Gouvernance',             'icon' => '🏛️', 'href' => '/admin/gouvernance.php'],
    'statistiques'     => ['label' => 'Chiffres clés',           'icon' => '📈', 'href' => '/admin/statistiques.php'],
    'metiers'          => ['label' => 'Nos métiers',             'icon' => '⚙️',  'href' => '/admin/metiers.php'],
    'contenu_enerca'   => ['label' => "Contenu L'ENERCA",        'icon' => '✏️',  'href' => '/admin/contenu_enerca.php'],
    'contenu_metiers'  => ['label' => 'Contenu Métiers',         'icon' => '📝', 'href' => '/admin/contenu_metiers.php'],
    'branchements'     => ['label' => 'Branchements',            'icon' => '🔌', 'href' => '/admin/branchements.php'],
    'infrastructures'  => ['label' => 'Infrastructures',         'icon' => '🏗️', 'href' => '/admin/infrastructures.php'],
    'histoire'         => ['label' => 'Histoire',                'icon' => '🕰️', 'href' => '/admin/histoire.php'],
    'projets'          => ['label' => 'Projets',                 'icon' => '📁', 'href' => '/admin/projets.php'],
    'actualites'       => ['label' => 'Actualités',              'icon' => '📰', 'href' => '/admin/actualites.php'],
    'partenaires'      => ['label' => 'Partenaires',             'icon' => '🤝', 'href' => '/admin/partenaires.php'],
    'documents'        => ['label' => 'Documents',               'icon' => '📄', 'href' => '/admin/documents.php'],
    'medias'           => ['label' => 'Médiathèque',             'icon' => '🎞️', 'href' => '/admin/medias.php'],
];

/* ── Entrée réservée aux admins (gestion des comptes) ── */
$menuGestionUsers = [
    'utilisateurs' => ['label' => 'Utilisateurs', 'icon' => '👤', 'href' => '/admin/utilisateurs.php'],
];

/* ── Entrée réservée au super_admin (historique des actions) ── */
$menuHistorique = [
    'historique' => ['label' => 'Historique', 'icon' => '🕵️', 'href' => '/admin/historique.php'],
];

/* ── Construction du menu selon le rôle ── */
if ($roleConnecte === 'super_admin') {
    $menuItems = array_merge($menuCommun, $menuGestionUsers, $menuHistorique);
} elseif ($roleConnecte === 'admin') {
    $menuItems = array_merge($menuCommun, $menuGestionUsers);
} else {
    /* redacteur : contenu éditorial + messages, sans gestion des comptes */
    $menuItems = $menuCommun;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? 'Administration — ENERCA') ?></title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/animations.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-brand">
            <a href="<?= BASE_URL ?>/index.php" target="_blank" class="admin-brand-logo-link" aria-label="ENERCA — Voir le site">
                <img src="<?= BASE_URL ?>/assets/images/logo-enerca-white.svg"
                     alt="Logo ENERCA"
                     class="admin-brand-logo"
                     width="148" height="44">
            </a>
            <span class="admin-brand-badge">Administration</span>
        </div>
        <nav class="admin-nav">
            <?php foreach ($menuItems as $key => $item): ?>
                <a href="<?= BASE_URL . $item['href'] ?>" class="<?= $activeMenu === $key ? 'active' : '' ?>">
                    <span><?= $item['icon'] ?></span> <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
            <div class="section-label">Autres</div>
            <a href="<?= BASE_URL ?>/index.php" target="_blank">🌐 Voir le site public</a>
            <?php if (in_array($roleConnecte, ['admin', 'super_admin'], true)): ?>
            <a href="<?= BASE_URL ?>/admin/utilisateurs.php?action=modifier&id=<?= (int)($adminCourant['id'] ?? 0) ?>">👤 Mon profil</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/admin/deconnexion.php">🚪 Déconnexion</a>
        </nav>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1><?= e($pageTitle ?? '') ?></h1>
            <div class="admin-user-chip">
                <span class="avatar"><?= e(strtoupper(substr($adminCourant['nom'] ?? '?', 0, 1))) ?></span>
                <span><?= e($adminCourant['nom'] ?? '') ?><br>
                <?php
                $roleLabels = [
                    'super_admin' => ['label' => 'Super Admin',    'color' => '#7c3aed'],
                    'admin'       => ['label' => 'Administrateur', 'color' => '#1d4ed8'],
                    'redacteur'   => ['label' => 'Rédacteur',      'color' => '#065f46'],
                ];
                $rl = $roleLabels[$roleConnecte] ?? ['label' => $roleConnecte, 'color' => '#444'];
                ?>
                <small style="color:<?= $rl['color'] ?>;font-weight:600;font-size:.72rem;text-transform:uppercase;letter-spacing:.5px;">
                    <?= e($rl['label']) ?>
                </small></span>
            </div>
        </div>
