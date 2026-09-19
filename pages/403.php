<?php
require_once __DIR__ . '/../config/bootstrap.php';
http_response_code(403);
$pageTitle       = "Accès non autorisé — ENERCA";
$pageDescription = "Vous n'êtes pas autorisé à accéder à cette ressource.";
require_once __DIR__ . '/../includes/header.php';
?>

<section class="error-page">
    <div class="error-bg-lines" aria-hidden="true">
        <svg viewBox="0 0 800 400" preserveAspectRatio="none">
            <path class="circuit-path" d="M0,200 Q200,80 400,200 T800,200"
                  stroke="rgba(232,0,28,.15)" stroke-width="2" fill="none"/>
            <path class="circuit-path delay-1" d="M0,280 Q200,160 400,280 T800,280"
                  stroke="rgba(255,255,255,.06)" stroke-width="1.5" fill="none"/>
        </svg>
    </div>

    <div class="error-inner reveal">
        <div class="error-code" aria-hidden="true">403</div>
        <div class="error-icon" aria-hidden="true">
            <svg width="72" height="72" viewBox="0 0 24 24" fill="none"
                 stroke="#e8001c" stroke-width="1.5" stroke-linecap="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
        </div>
        <h1>Accès non autorisé</h1>
        <p class="error-lead">
            Vous n'avez pas les droits nécessaires pour accéder à cette section.<br>
            Si vous pensez qu'il s'agit d'une erreur, contactez l'ENERCA.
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
    </div>
</section>

<?php /* Styles identiques à 404.php — inlinés pour éviter une dépendance */ ?>
<style>
.error-page {
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--blue-900);
    position: relative;
    overflow: hidden;
    padding: clamp(40px,8vw,100px) clamp(16px,5vw,40px);
}
.error-bg-lines { position:absolute; inset:0; pointer-events:none; }
.error-bg-lines svg { width:100%; height:100%; }
.error-inner { position:relative; z-index:1; text-align:center; max-width:560px; }
.error-code {
    font-family: var(--font-display);
    font-size: clamp(6rem,20vw,10rem);
    font-weight: 700;
    color: rgba(232,0,28,.12);
    line-height: 1;
    position: absolute;
    top: -20px; left: 50%;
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
    padding-top: clamp(60px,10vw,90px);
}
.error-inner h1 { font-size:clamp(1.6rem,5vw,2.6rem); color:#fff; margin:0 0 16px; }
.error-lead { color:#93aac2; font-size:clamp(.92rem,2.5vw,1.05rem); line-height:1.7; margin:0 0 36px; }
.error-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    justify-content: center;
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
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
