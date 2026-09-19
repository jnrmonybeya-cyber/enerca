<?php
if (!defined('BASE_URL')) define('BASE_URL', '');
$pageTitle       = $pageTitle       ?? "ENERCA — Énergie Centrafricaine";
$pageDescription = $pageDescription ?? "Site officiel de l'ENERCA : production, transport et distribution de l'électricité en République centrafricaine.";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<meta property="og:site_name" content="ENERCA — Énergie Centrafricaine">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= BASE_URL ?>/assets/images/og-enerca.jpg">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/favicon.svg" type="image/svg+xml">
<link rel="icon" href="<?= BASE_URL ?>/assets/images/favicon.png" type="image/png">
<link rel="canonical" href="<?= BASE_URL . e($_SERVER['REQUEST_URI'] ?? '/') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/animations.css">
<style>
/* Fond hero : carte RCA avec dégradé de lisibilité */
.hero {
    background:
        linear-gradient(to right,
            #001a4d        0%,
            #001a4d       42%,
            rgba(0,26,77,.86) 58%,
            rgba(0,26,77,.35) 76%,
            rgba(0,26,77,.10) 100%
        ),
        radial-gradient(ellipse at 18% 0%, #0d3a6c 0%, #001a4d 55%),
        url('<?= BASE_URL ?>/assets/images/carte-rca.png') right center / auto 88% no-repeat,
        #001a4d;
}
@media (max-width: 900px) {
    .hero {
        background:
            linear-gradient(to bottom,
                rgba(0,26,77,.92) 0%,
                rgba(0,26,77,.78) 55%,
                rgba(0,26,77,.92) 100%
            ),
            url('<?= BASE_URL ?>/assets/images/carte-rca.png') center 20% / 55% no-repeat,
            #001a4d;
    }
}
@media (max-width: 540px) {
    .hero {
        background:
            linear-gradient(to bottom,
                rgba(0,26,77,.95) 0%,
                rgba(0,26,77,.82) 50%,
                rgba(0,26,77,.95) 100%
            ),
            url('<?= BASE_URL ?>/assets/images/carte-rca.png') center 15% / 70% no-repeat,
            #001a4d;
    }
}
</style>
<?php if (!empty($extraHead)): foreach ($extraHead as $tag) { echo $tag . "\n"; } endif; ?>

<style>
/* ============================================================
   DROPDOWN SOUS-MENUS
   ============================================================ */
.main-nav .has-dropdown {
    position: relative;
}
.main-nav .has-dropdown > a {
    display: flex;
    align-items: center;
    gap: 4px;
}
.main-nav .has-dropdown > a::after {
    content: '';
    display: inline-block;
    width: 0; height: 0;
    border-left: 4px solid transparent;
    border-right: 4px solid transparent;
    border-top: 5px solid currentColor;
    opacity: .7;
    transition: transform .2s;
    flex-shrink: 0;
}
.main-nav .has-dropdown:hover > a::after,
.main-nav .has-dropdown.open > a::after {
    transform: rotate(180deg);
}
.dropdown-menu {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    min-width: 230px;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-lg);
    padding: 6px 0;
    opacity: 0;
    pointer-events: none;
    transform: translateY(8px);
    transition: opacity .18s ease, transform .18s ease;
    z-index: 200;
    list-style: none;
    margin: 0;
}
.main-nav .has-dropdown:hover .dropdown-menu,
.main-nav .has-dropdown.open .dropdown-menu {
    opacity: 1;
    pointer-events: auto;
    transform: translateY(0);
}
.dropdown-menu li a {
    display: block;
    padding: 9px 18px;
    font-size: .88rem;
    color: var(--text-main);
    white-space: nowrap;
    transition: background .13s, color .13s;
}
.dropdown-menu li a:hover {
    background: var(--gray-50);
    color: var(--blue-700);
}
.dropdown-divider {
    height: 1px;
    background: var(--border);
    margin: 4px 0;
}

</style>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a href="#main-content" class="skip-link">Aller au contenu principal</a>

<header class="site-header">
    <div class="header-inner">

        <!-- Logo -->
        <a href="<?= BASE_URL ?>/index.php" class="brand" aria-label="ENERCA — Accueil">
            <img src="<?= BASE_URL ?>/assets/images/logo-enerca.svg"
                 alt="Logo ENERCA — Énergie Centrafricaine"
                 class="brand-logo" width="180" height="52">
        </a>

        <!-- Navigation principale -->
        <nav class="main-nav" aria-label="Menu principal">

            <a href="<?= BASE_URL ?>/index.php">Accueil</a>

            <!-- Sous-menu : L'ENERCA -->
            <div class="has-dropdown">
                <a href="<?= BASE_URL ?>/pages/enerca.php" aria-haspopup="true">L'ENERCA</a>
                <ul class="dropdown-menu" role="menu">
                    <li><a href="<?= BASE_URL ?>/pages/enerca.php">Présentation</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/metiers.php">Nos métiers</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/gouvernance.php">Gouvernance</a></li>
                    <li class="dropdown-divider" role="separator"></li>
                    <li><a href="<?= BASE_URL ?>/pages/histoire.php">Histoire</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/infrastructures.php">Infrastructures</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/projets.php">Projets</a></li>
                </ul>
            </div>

            <a href="<?= BASE_URL ?>/pages/partenaires.php">Partenaires</a>

            <!-- Sous-menu : Informations -->
            <div class="has-dropdown">
                <a href="<?= BASE_URL ?>/pages/actualites.php" aria-haspopup="true">Informations</a>
                <ul class="dropdown-menu" role="menu">
                    <li><a href="<?= BASE_URL ?>/pages/actualites.php">Actualités</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/media.php">Média</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/tableau-de-bord.php">L'électricité en chiffres</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/documentation.php">Documentation</a></li>
                    <li class="dropdown-divider" role="separator"></li>
                    <li><a href="<?= BASE_URL ?>/pages/branchement.php">Demande de branchement</a></li>
                </ul>
            </div>

            <a href="<?= BASE_URL ?>/pages/contact.php">Contact</a>

        </nav>

        <!-- Actions header -->
        <div class="header-actions">
            <button type="button" class="menu-toggle" aria-label="Ouvrir le menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>

    </div>
</header>

<main id="main-content">
