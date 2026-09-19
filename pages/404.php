<?php
require_once __DIR__ . '/../config/bootstrap.php';
http_response_code(404);
$pageTitle       = "Page introuvable — ENERCA";
$pageDescription = "La page que vous recherchez n'existe pas ou a été déplacée.";
require_once __DIR__ . '/../includes/header.php';
?>

<section class="error-page">
    <div class="error-bg-lines" aria-hidden="true">
        <svg viewBox="0 0 800 400" preserveAspectRatio="none">
            <path class="circuit-path" d="M0,200 Q200,80 400,200 T800,200" stroke="rgba(245,166,35,.18)" stroke-width="2" fill="none"/>
            <path class="circuit-path delay-1" d="M0,280 Q200,160 400,280 T800,280" stroke="rgba(255,255,255,.07)" stroke-width="1.5" fill="none"/>
        </svg>
    </div>

    <div class="error-inner reveal">
        <div class="error-code" aria-hidden="true">404</div>
        <div class="error-icon" aria-hidden="true">
            <svg width="72" height="72" viewBox="0 0 24 24" fill="none"
                 stroke="var(--gold-500)" stroke-width="1.5" stroke-linecap="round">
                <circle cx="12" cy="12" r="10"/>
                <path d="M12 8v4M12 16h.01"/>
            </svg>
        </div>
        <h1>Cette page n'existe pas</h1>
        <p class="error-lead">
            La page que vous cherchez a peut-être été déplacée, renommée ou n'a jamais existé.<br>
            Pas d'inquiétude, retournez à l'accueil pour continuer.
        </p>

        <div class="error-actions">
            <a href="<?= BASE_URL ?>/" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
                Retour à l'accueil
            </a>
            <a href="javascript:history.back()" class="btn btn-ghost">← Page précédente</a>
            <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-ghost">Nous contacter</a>
        </div>

        <div class="error-suggestions">
            <p class="eyebrow" style="margin-bottom:14px;">Vous cherchiez peut-être…</p>
            <div class="error-links">
                <a href="<?= BASE_URL ?>/pages/actualites.php">Actualités</a>
                <a href="<?= BASE_URL ?>/pages/infrastructures.php">Infrastructures</a>
                <a href="<?= BASE_URL ?>/pages/projets.php">Projets</a>
                <a href="<?= BASE_URL ?>/pages/tableau-de-bord.php">Électricité en chiffres</a>
                <a href="<?= BASE_URL ?>/pages/contact.php">Contact</a>
            </div>
        </div>
    </div>
</section>

<style>
.error-page {
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--blue-900);
    position: relative;
    overflow: hidden;
    padding: clamp(40px, 8vw, 100px) clamp(16px, 5vw, 40px);
}
.error-bg-lines {
    position: absolute;
    inset: 0;
    pointer-events: none;
}
.error-bg-lines svg {
    width: 100%; height: 100%;
}
.error-inner {
    position: relative;
    z-index: 1;
    text-align: center;
    max-width: 620px;
}
.error-code {
    font-family: var(--font-display);
    font-size: clamp(6rem, 20vw, 10rem);
    font-weight: 700;
    color: rgba(245,166,35,.15);
    line-height: 1;
    position: absolute;
    top: -20px;
    left: 50%;
    transform: translateX(-50%);
    pointer-events: none;
    user-select: none;
    white-space: nowrap;
}
.error-icon {
    margin-bottom: 18px;
    display: flex;
    justify-content: center;
    position: relative;
    z-index: 1;
    padding-top: clamp(60px, 10vw, 90px);
}
.error-inner h1 {
    font-size: clamp(1.6rem, 5vw, 2.6rem);
    color: #fff;
    margin: 0 0 16px;
}
.error-lead {
    color: #93aac2;
    font-size: clamp(0.92rem, 2.5vw, 1.05rem);
    line-height: 1.7;
    margin: 0 0 36px;
}
.error-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    justify-content: center;
    margin-bottom: 48px;
}
.error-actions .btn-ghost {
    background: rgba(255,255,255,.08);
    border-color: rgba(255,255,255,.18);
    color: #c4d8ee;
}
.error-actions .btn-ghost:hover {
    background: rgba(255,255,255,.15);
    color: #fff;
}
.error-suggestions {
    border-top: 1px solid rgba(255,255,255,.1);
    padding-top: 28px;
}
.error-suggestions .eyebrow {
    color: var(--gold-400);
}
.error-links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    justify-content: center;
}
.error-links a {
    padding: 7px 16px;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 100px;
    font-size: .85rem;
    color: #93aac2;
    transition: background .15s, color .15s, border-color .15s;
}
.error-links a:hover {
    background: rgba(255,255,255,.08);
    color: #fff;
    border-color: rgba(255,255,255,.3);
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
