<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "Média — ENERCA";
$pageDescription = "Photos, vidéos et interviews de l'ENERCA : Boali, Sakaï 1, Danzi, Sakaï 2, Bangui et les équipes.";

/* ------------------------------------------------------------------ */
/* Chargement des médias depuis la base                                  */
/* ------------------------------------------------------------------ */
$photosParAlbum = [];
$videos         = [];
$interviews     = [];

try {
    $rows = db()->query("SELECT * FROM medias WHERE type = 'photo' ORDER BY album, created_at DESC")->fetchAll();
    foreach ($rows as $m) { $photosParAlbum[$m['album']][] = $m; }

    $videos     = db()->query("SELECT * FROM medias WHERE type = 'video'     ORDER BY created_at DESC")->fetchAll();
    $interviews = db()->query("SELECT * FROM medias WHERE type = 'interview' ORDER BY created_at DESC")->fetchAll();
} catch (Throwable $e) { /* base non initialisée */ }

/* Albums à afficher (définis + ceux présents en base) */
$albumsRef = ['Boali', 'Sakaï 1', 'Danzi', 'Sakaï 2', 'Bangui', 'Équipes ENERCA'];
$albumsBdd = array_keys($photosParAlbum);
$albums    = array_unique(array_merge($albumsRef, $albumsBdd));

/* ------------------------------------------------------------------ */
/* Helpers                                                               */
/* ------------------------------------------------------------------ */
function youtubeId(string $url): ?string {
    if (preg_match('/(?:youtu\.be\/|[?&]v=)([a-zA-Z0-9_-]{11})/', $url, $m)) return $m[1];
    return null;
}
function vimeoId(string $url): ?string {
    if (preg_match('/vimeo\.com\/(\d+)/', $url, $m)) return $m[1];
    return null;
}
function embedUrl(string $src): string {
    if ($ytId = youtubeId($src)) return "https://www.youtube.com/embed/{$ytId}?autoplay=1&rel=0";
    if ($viId = vimeoId($src))   return "https://player.vimeo.com/video/{$viId}?autoplay=1";
    return $src; // fichier local
}
function thumbUrl(string $src, string $base): string {
    if ($ytId = youtubeId($src)) return "https://img.youtube.com/vi/{$ytId}/mqdefault.jpg";
    if ($viId = vimeoId($src))   return "https://vumbnail.com/{$viId}.jpg";
    return $base . '/' . $src;
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ============================================================ -->
<!-- HERO                                                           -->
<!-- ============================================================ -->
<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Photos · Vidéos · Interviews</div>
        <h1 style="font-size:var(--step-3);">Média</h1>
        <p class="hero-lead">Découvrez les sites, les projets et les équipes de l'ENERCA en images et en vidéos.</p>
    </div>
</section>

<!-- ============================================================ -->
<!-- NAVIGATION INTERNE                                             -->
<!-- ============================================================ -->
<nav class="media-tabs" aria-label="Sections média">
    <a href="#albums"     class="media-tab active" data-section="albums">🖼 Nos albums</a>
    <a href="#videos"     class="media-tab"        data-section="videos">🎬 Vidéos</a>
    <a href="#interviews" class="media-tab"        data-section="interviews">🎤 Interviews</a>
</nav>

<!-- ============================================================ -->
<!-- SECTION : NOS ALBUMS                                           -->
<!-- ============================================================ -->
<section class="section media-section" id="albums">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Galerie photos</p>
            <h2>Nos albums</h2>
        </div>

        <?php if (empty($photosParAlbum)): ?>
            <div class="alert alert-info">Aucune photo publiée pour le moment.</div>
        <?php else: ?>

            <!-- Sélecteur d'albums -->
            <div class="album-tabs" id="album-tabs">
                <?php foreach ($albums as $i => $album):
                    $count = count($photosParAlbum[$album] ?? []);
                    if ($count === 0) continue;
                ?>
                    <button class="album-tab <?= $i === 0 ? 'active' : '' ?>"
                            data-album="album-<?= e(preg_replace('/[^a-z0-9]/i','_', $album)) ?>">
                        <?= e($album) ?>
                        <span class="album-count"><?= $count ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Grilles par album -->
            <?php $first = true; foreach ($albums as $album):
                $photos = $photosParAlbum[$album] ?? [];
                if (empty($photos)) continue;
                $albumId = 'album-' . preg_replace('/[^a-z0-9]/i','_', $album);
            ?>
                <div class="album-grid" id="<?= $albumId ?>" <?= $first ? '' : 'style="display:none;"' ?>>
                    <?php foreach ($photos as $idx => $p): ?>
                        <button class="photo-thumb"
                                aria-label="Agrandir : <?= e($p['titre'] ?? $p['legende'] ?? $album) ?>"
                                data-lightbox-src="<?= BASE_URL . '/' . e($p['fichier']) ?>"
                                data-lightbox-caption="<?= e($p['legende'] ?? $p['titre'] ?? '') ?>"
                                data-lightbox-group="<?= e($albumId) ?>"
                                data-lightbox-index="<?= $idx ?>">
                            <img src="<?= BASE_URL . '/' . e($p['fichier']) ?>"
                                 alt="<?= e($p['titre'] ?? $p['legende'] ?? $album) ?>"
                                 width="800" height="600"
                                 loading="lazy">
                            <?php if ($p['legende']): ?>
                                <span class="photo-caption"><?= e($p['legende']) ?></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php $first = false; endforeach; ?>

        <?php endif; ?>

        <!-- Albums vides (info) -->
        <?php
        $albumsVides = array_filter($albumsRef, fn($a) => empty($photosParAlbum[$a]));
        if (!empty($albumsVides)): ?>
            <div style="margin-top:24px;">
                <p class="eyebrow" style="margin-bottom:12px;">Albums à venir</p>
                <div class="grid grid-3">
                    <?php foreach ($albumsVides as $av): ?>
                        <div class="card" style="opacity:.6;">
                            <h4><?= e($av) ?></h4>
                            <span class="badge badge-confirm">Aucune photo publiée</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============================================================ -->
<!-- SECTION : VIDÉOS                                               -->
<!-- ============================================================ -->
<section class="section section-alt media-section" id="videos">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Vidéos</p>
            <h2>Reportages et présentations</h2>
        </div>

        <?php if (empty($videos)): ?>
            <div class="alert alert-info">Aucune vidéo publiée pour le moment.</div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($videos as $v):
                    $thumb   = thumbUrl($v['fichier'], BASE_URL);
                    $embed   = embedUrl($v['fichier']);
                    $isLocal = !filter_var($v['fichier'], FILTER_VALIDATE_URL);
                ?>
                    <button class="video-card"
                            data-video-src="<?= e($embed) ?>"
                            data-video-title="<?= e($v['titre'] ?? '') ?>"
                            data-video-local="<?= $isLocal ? '1' : '0' ?>"
                            data-video-local-src="<?= $isLocal ? BASE_URL . '/' . e($v['fichier']) : '' ?>"
                            aria-label="Lire : <?= e($v['titre'] ?? 'vidéo') ?>">
                        <div class="video-thumb">
                            <img src="<?= e($thumb) ?>" alt="<?= e($v['titre'] ?? '') ?>"
                                 width="320" height="180" loading="lazy"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                            <div class="video-no-thumb" style="display:none;">🎬</div>
                            <div class="video-play-btn" aria-hidden="true">
                                <svg viewBox="0 0 44 44" width="52" height="52"><circle cx="22" cy="22" r="22" fill="rgba(0,0,0,.55)"/><polygon points="17,12 36,22 17,32" fill="#fff"/></svg>
                            </div>
                        </div>
                        <?php if ($v['titre'] || $v['legende']): ?>
                            <div class="video-info">
                                <?php if ($v['titre']): ?><strong><?= e($v['titre']) ?></strong><?php endif; ?>
                                <?php if ($v['legende']): ?><span><?= e($v['legende']) ?></span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============================================================ -->
<!-- SECTION : INTERVIEWS                                           -->
<!-- ============================================================ -->
<section class="section media-section" id="interviews">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Interviews</p>
            <h2>La parole aux équipes ENERCA</h2>
        </div>

        <?php if (empty($interviews)): ?>
            <div class="alert alert-info">Les interviews seront publiées ici au fil des reportages réalisés sur le terrain.</div>
        <?php else: ?>
            <div class="interviews-list">
                <?php foreach ($interviews as $idx => $itw):
                    $hasEchange  = !empty($itw['echange']);
                    $hasResume   = !empty($itw['resume']);
                    $hasContexte = !empty($itw['contexte']);
                    // Formater l'échange Q/R en HTML
                    $echangeHtml = '';
                    if ($hasEchange) {
                        $lignes = explode("\n", trim($itw['echange']));
                        foreach ($lignes as $ligne) {
                            $ligne = trim($ligne);
                            if ($ligne === '') { $echangeHtml .= '<br>'; continue; }
                            if (preg_match('/^Q\s*:/i', $ligne)) {
                                $echangeHtml .= '<p class="itw-question">' . e(preg_replace('/^Q\s*:\s*/i', '', $ligne)) . '</p>';
                            } elseif (preg_match('/^R\s*:/i', $ligne)) {
                                $echangeHtml .= '<p class="itw-reponse">' . e(preg_replace('/^R\s*:\s*/i', '', $ligne)) . '</p>';
                            } else {
                                $echangeHtml .= '<p class="itw-texte">' . e($ligne) . '</p>';
                            }
                        }
                    }
                    $cardId = 'interview-' . $idx;
                ?>
                <article class="interview-card" id="<?= $cardId ?>">

                    <!-- ---- En-tête : photo + identité ---- -->
                    <div class="interview-header">
                        <div class="interview-photo-wrap">
                            <img src="<?= BASE_URL . '/' . e($itw['fichier']) ?>"
                                 alt="<?= e($itw['titre'] ?? 'Interviewé(e)') ?>"
                                 class="interview-photo"
                                 width="150" height="150"
                                 loading="lazy">
                        </div>
                        <div class="interview-identity">
                            <?php if ($itw['titre']): ?>
                                <h3 class="interview-nom"><?= e($itw['titre']) ?></h3>
                            <?php endif; ?>
                            <?php if ($itw['legende']): ?>
                                <p class="interview-fonction"><?= e($itw['legende']) ?></p>
                            <?php endif; ?>
                            <?php if ($itw['album']): ?>
                                <span class="tag"><?= e($itw['album']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ---- Corps sur fond blanc ---- -->
                    <div class="interview-body">

                        <?php if ($hasContexte): ?>
                            <div class="interview-section interview-contexte">
                                <p class="itw-section-label">Contexte</p>
                                <p><?= nl2br(e($itw['contexte'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if ($hasResume): ?>
                            <div class="interview-section interview-resume">
                                <p class="itw-section-label">Résumé</p>
                                <p><?= nl2br(e($itw['resume'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if ($hasEchange): ?>
                            <div class="interview-section interview-echange" id="echange-<?= $cardId ?>" hidden>
                                <p class="itw-section-label">Échange</p>
                                <div class="itw-dialogue">
                                    <?= $echangeHtml ?>
                                </div>
                            </div>
                            <button class="btn btn-ghost btn-sm itw-toggle"
                                    data-target="echange-<?= $cardId ?>"
                                    aria-expanded="false">
                                Lire l'échange complet ↓
                            </button>
                        <?php endif; ?>

                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============================================================ -->
<!-- LIGHTBOX IMAGE                                                 -->
<!-- ============================================================ -->
<div id="lightbox" class="lightbox" role="dialog" aria-modal="true" aria-label="Visionneuse" hidden>
    <div class="lightbox-backdrop"></div>
    <div class="lightbox-inner">
        <button class="lightbox-close" aria-label="Fermer">✕</button>
        <button class="lightbox-prev" aria-label="Précédent">&#8249;</button>
        <button class="lightbox-next" aria-label="Suivant">&#8250;</button>
        <figure class="lightbox-figure">
            <img id="lightbox-img" src="" alt="" width="1060" height="800" draggable="false">
            <figcaption id="lightbox-caption"></figcaption>
        </figure>
    </div>
</div>

<!-- ============================================================ -->
<!-- PLAYER VIDÉO PLEIN ÉCRAN                                       -->
<!-- ============================================================ -->
<div id="video-player" class="video-overlay" role="dialog" aria-modal="true" aria-label="Lecteur vidéo" hidden>
    <div class="video-overlay-backdrop"></div>
    <div class="video-overlay-inner">
        <button class="lightbox-close" id="video-close" aria-label="Fermer">✕</button>
        <div class="video-wrapper" id="video-wrapper"></div>
    </div>
</div>

<!-- ============================================================ -->
<!-- STYLES                                                         -->
<!-- ============================================================ -->
<style>
/* ----- Onglets média (albums / vidéos / interviews) ----- */
.media-tabs {
    display: flex;
    gap: 0;
    border-bottom: 2px solid var(--border);
    background: var(--white);
    position: sticky;
    top: 0;
    z-index: 10;
    padding: 0 max(1rem, calc((100vw - 1200px)/2));
}
.media-tab {
    padding: 14px 22px;
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--text-muted);
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    transition: color .2s, border-color .2s;
    cursor: pointer;
    background: none;
    border-top: none;
    border-left: none;
    border-right: none;
    text-decoration: none;
}
.media-tab.active, .media-tab:hover { color: var(--blue-700); border-bottom-color: var(--blue-700); }

/* ----- Tabs album ----- */
.album-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}
.album-tab {
    padding: 7px 16px;
    border-radius: 100px;
    border: 1px solid var(--border);
    background: var(--white);
    cursor: pointer;
    font-size: 0.88rem;
    font-weight: 500;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: 6px;
    transition: background .15s, color .15s, border-color .15s;
}
.album-tab.active, .album-tab:hover {
    background: var(--blue-700);
    color: #fff;
    border-color: var(--blue-700);
}
.album-count {
    background: rgba(255,255,255,.25);
    border-radius: 100px;
    font-size: 0.75rem;
    padding: 1px 7px;
    font-family: var(--font-data);
}
.album-tab:not(.active) .album-count { background: var(--gray-100); color: var(--text-muted); }

/* ----- Grille photos ----- */
.album-grid {
    columns: 3;
    column-gap: 12px;
}
@media (max-width: 900px) { .album-grid { columns: 2; } }
@media (max-width: 540px) { .album-grid { columns: 1; } }

.photo-thumb {
    display: block;
    width: 100%;
    break-inside: avoid;
    margin-bottom: 12px;
    border-radius: var(--radius-md);
    overflow: hidden;
    cursor: zoom-in;
    position: relative;
    border: none;
    padding: 0;
    background: none;
}
.photo-thumb img {
    width: 100%;
    height: auto;        /* préserve le ratio déclaré par width/height HTML */
    aspect-ratio: 4 / 3; /* réserve l'espace avant chargement → réduit le CLS */
    object-fit: cover;
    display: block;
    transition: transform .3s ease;
    border-radius: var(--radius-md);
}
.photo-thumb:hover img { transform: scale(1.03); }
.photo-caption {
    position: absolute;
    bottom: 0; left: 0; right: 0;
    background: linear-gradient(transparent, rgba(0,0,0,.65));
    color: #fff;
    font-size: 0.78rem;
    padding: 20px 10px 8px;
    border-radius: 0 0 var(--radius-md) var(--radius-md);
    opacity: 0;
    transition: opacity .2s;
    pointer-events: none;
}
.photo-thumb:hover .photo-caption,
.photo-thumb:focus .photo-caption { opacity: 1; }

/* ----- Carte vidéo ----- */
.video-card {
    border: none;
    padding: 0;
    background: none;
    cursor: pointer;
    border-radius: var(--radius-md);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: transform .2s, box-shadow .2s;
    display: flex;
    flex-direction: column;
    text-align: left;
}
.video-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
.video-thumb {
    position: relative;
    aspect-ratio: 16/9;
    background: var(--gray-900);
    overflow: hidden;
}
.video-thumb img {
    width: 100%; height: 100%;
    aspect-ratio: 16 / 9; /* réserve l'espace 16:9 avant chargement → réduit le CLS */
    object-fit: cover;
    transition: transform .3s;
}
.video-card:hover .video-thumb img { transform: scale(1.04); }
.video-no-thumb {
    width: 100%; height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: var(--gray-400);
}
.video-play-btn {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform .2s;
}
.video-card:hover .video-play-btn { transform: scale(1.1); }
.video-info {
    padding: 10px 12px;
    background: var(--white);
    border: 1px solid var(--border);
    border-top: none;
    border-radius: 0 0 var(--radius-md) var(--radius-md);
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.video-info strong { font-size: 0.9rem; color: var(--text-main); }
.video-info span   { font-size: 0.8rem; color: var(--text-muted); }

/* ----- Interview ----- */
.interviews-list {
    display: flex;
    flex-direction: column;
    gap: clamp(28px, 5vw, 48px);
}
.interview-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
}

/* En-tête photo + identité */
.interview-header {
    display: flex;
    align-items: center;
    gap: clamp(16px, 4vw, 32px);
    background: var(--blue-900);
    padding: clamp(20px, 4vw, 36px);
}
.interview-photo-wrap {
    flex-shrink: 0;
    width: clamp(80px, 18vw, 150px);
    height: clamp(80px, 18vw, 150px);
    border-radius: 50%;
    overflow: hidden;
    border: 4px solid var(--gold-500);
    box-shadow: 0 4px 20px rgba(0,0,0,.4);
}
.interview-photo {
    width: 100%;
    height: 100%;
    aspect-ratio: 1 / 1; /* réserve le carré avant chargement → réduit le CLS */
    object-fit: cover;
    display: block;
}
.interview-identity { flex: 1; }
.interview-nom {
    font-size: clamp(1.1rem, 3vw, 1.5rem);
    color: var(--white);
    margin: 0 0 4px;
}
.interview-fonction {
    font-size: clamp(0.82rem, 2.2vw, 0.95rem);
    color: var(--gold-400);
    font-weight: 600;
    margin: 0 0 10px;
}
.interview-identity .tag {
    background: rgba(255,255,255,.15);
    color: #c4d8ee;
    font-size: 0.78rem;
}

/* Corps sur fond blanc */
.interview-body {
    background: var(--white);
    padding: clamp(20px, 4vw, 36px);
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.interview-section { }
.itw-section-label {
    font-family: var(--font-data);
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: .1em;
    color: var(--gold-600);
    font-weight: 700;
    margin: 0 0 8px;
}
.interview-contexte {
    background: var(--gray-50);
    border-left: 4px solid var(--blue-500);
    padding: clamp(12px, 2.5vw, 18px);
    border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
}
.interview-contexte p { margin: 0; font-size: 0.92rem; color: var(--text-muted); font-style: italic; }
.interview-resume p { margin: 0; font-size: clamp(0.9rem, 2.2vw, 1rem); line-height: 1.7; color: var(--text-main); }

/* Échange Q/R */
.interview-echange[hidden] { display: none; }
.interview-echange { margin-top: 4px; animation: slideDown .25s ease; }
.itw-dialogue { display: flex; flex-direction: column; gap: 12px; }
.itw-question {
    margin: 0;
    font-weight: 700;
    color: var(--blue-800);
    font-size: clamp(0.88rem, 2.2vw, 0.95rem);
    padding-left: clamp(12px, 3vw, 18px);
    border-left: 3px solid var(--blue-600);
}
.itw-question::before { content: 'Q  '; color: var(--blue-500); font-family: var(--font-data); font-size: .8em; }
.itw-reponse {
    margin: 0;
    color: var(--text-main);
    font-size: clamp(0.88rem, 2.2vw, 0.95rem);
    line-height: 1.7;
    padding-left: clamp(12px, 3vw, 18px);
    border-left: 3px solid var(--gold-400);
}
.itw-reponse::before { content: 'R  '; color: var(--gold-600); font-family: var(--font-data); font-size: .8em; }
.itw-texte { margin: 0; color: var(--text-muted); font-size: 0.9rem; }
.itw-toggle {
    align-self: flex-start;
    margin-top: 4px;
    transition: color .15s;
}
.itw-toggle[aria-expanded="true"] { color: var(--blue-700); }

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-8px); }
    to   { opacity: 1; transform: translateY(0); }
}

@media (max-width: 480px) {
    .interview-header { flex-direction: column; align-items: flex-start; gap: 16px; }
    .interview-photo-wrap { width: 90px; height: 90px; }
}

/* ----- Lightbox image ----- */
.lightbox {
    position: fixed; inset: 0; z-index: 9000;
    display: flex; align-items: center; justify-content: center;
}
.lightbox[hidden] { display: none; }
.lightbox-backdrop {
    position: absolute; inset: 0;
    background: rgba(0,0,0,.92);
    backdrop-filter: blur(6px);
    cursor: zoom-out;
}
.lightbox-inner {
    position: relative;
    z-index: 1;
    max-width: min(92vw, 1100px);
    max-height: 90vh;
    display: flex;
    align-items: center;
    justify-content: center;
}
.lightbox-figure { margin: 0; text-align: center; }
.lightbox-figure img {
    max-width: min(90vw, 1060px);
    max-height: 82vh;
    border-radius: var(--radius-md);
    object-fit: contain;
    box-shadow: 0 20px 60px rgba(0,0,0,.6);
    display: block;
}
.lightbox-figure figcaption {
    color: rgba(255,255,255,.7);
    font-size: 0.85rem;
    margin-top: 10px;
}
.lightbox-close {
    position: fixed;
    top: 18px; right: 22px;
    background: rgba(255,255,255,.12);
    color: #fff;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 50%;
    width: 40px; height: 40px;
    font-size: 1rem;
    cursor: pointer;
    z-index: 2;
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.lightbox-close:hover { background: rgba(255,255,255,.25); }
.lightbox-prev, .lightbox-next {
    position: fixed;
    top: 50%; transform: translateY(-50%);
    background: rgba(255,255,255,.1);
    border: 1px solid rgba(255,255,255,.15);
    color: #fff;
    border-radius: 50%;
    width: 46px; height: 46px;
    font-size: 1.8rem;
    cursor: pointer;
    z-index: 2;
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
    line-height: 1;
    padding: 0;
}
.lightbox-prev { left: 16px; }
.lightbox-next { right: 16px; }
.lightbox-prev:hover, .lightbox-next:hover { background: rgba(255,255,255,.22); }

/* ----- Overlay vidéo ----- */
.video-overlay {
    position: fixed; inset: 0; z-index: 9000;
    display: flex; align-items: center; justify-content: center;
}
.video-overlay[hidden] { display: none; }
.video-overlay-backdrop {
    position: absolute; inset: 0;
    background: rgba(0,0,0,.95);
    cursor: pointer;
}
.video-overlay-inner {
    position: relative; z-index: 1;
    width: min(92vw, 1060px);
}
.video-wrapper {
    width: 100%;
    aspect-ratio: 16/9;
    background: #000;
    border-radius: var(--radius-md);
    overflow: hidden;
}
.video-wrapper iframe,
.video-wrapper video {
    width: 100%; height: 100%;
    border: none;
    display: block;
}
</style>

<!-- ============================================================ -->
<!-- JAVASCRIPT                                                     -->
<!-- ============================================================ -->
<script>
(function () {
    /* ---- Onglets sections (Albums / Vidéos / Interviews) ---- */
    const mediaTabs = document.querySelectorAll('.media-tab');
    const mediaSections = document.querySelectorAll('.media-section');

    mediaTabs.forEach(tab => {
        tab.addEventListener('click', e => {
            e.preventDefault();
            const target = tab.dataset.section;
            mediaTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            mediaSections.forEach(s => {
                s.style.display = (s.id === target || target === 'tous') ? '' : 'none';
            });
            document.getElementById(target)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    /* ---- Onglets albums ---- */
    document.querySelectorAll('.album-tab').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.album;
            document.querySelectorAll('.album-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.album-grid').forEach(g => {
                g.style.display = g.id === target ? '' : 'none';
            });
        });
    });

    /* ---- LIGHTBOX IMAGE ---- */
    const lb = document.getElementById('lightbox');
    const lbImg = document.getElementById('lightbox-img');
    const lbCap = document.getElementById('lightbox-caption');
    let lbGroup = [];
    let lbIndex = 0;

    function openLightbox(src, caption, group, index) {
        lbImg.src = src;
        lbImg.alt = caption || '';
        lbCap.textContent = caption || '';
        lbGroup = group;
        lbIndex = index;
        lb.hidden = false;
        document.body.style.overflow = 'hidden';
        lb.querySelector('.lightbox-prev').style.display = group.length > 1 ? '' : 'none';
        lb.querySelector('.lightbox-next').style.display = group.length > 1 ? '' : 'none';
        lbImg.focus();
    }

    function closeLightbox() {
        lb.hidden = true;
        document.body.style.overflow = '';
        lbImg.src = '';
    }

    function navigateLightbox(dir) {
        lbIndex = (lbIndex + dir + lbGroup.length) % lbGroup.length;
        const item = lbGroup[lbIndex];
        lbImg.src = item.src;
        lbImg.alt = item.caption || '';
        lbCap.textContent = item.caption || '';
    }

    // Collecte les groupes
    document.querySelectorAll('[data-lightbox-src]').forEach(btn => {
        btn.addEventListener('click', () => {
            const groupKey = btn.dataset.lightboxGroup;
            const groupItems = [...document.querySelectorAll(`[data-lightbox-group="${groupKey}"]`)]
                .map(el => ({ src: el.dataset.lightboxSrc, caption: el.dataset.lightboxCaption }));
            openLightbox(btn.dataset.lightboxSrc, btn.dataset.lightboxCaption, groupItems, parseInt(btn.dataset.lightboxIndex) || 0);
        });
    });

    lb.querySelector('.lightbox-close').addEventListener('click', closeLightbox);
    lb.querySelector('.lightbox-backdrop').addEventListener('click', closeLightbox);
    lb.querySelector('.lightbox-prev').addEventListener('click', () => navigateLightbox(-1));
    lb.querySelector('.lightbox-next').addEventListener('click', () => navigateLightbox(+1));

    /* ---- PLAYER VIDÉO ---- */
    const vp = document.getElementById('video-player');
    const vw = document.getElementById('video-wrapper');

    function openVideo(embedSrc, title, isLocal, localSrc) {
        vw.innerHTML = '';
        if (isLocal === '1') {
            const vid = document.createElement('video');
            vid.src = localSrc;
            vid.controls = true;
            vid.autoplay = true;
            vid.setAttribute('playsinline', '');
            vw.appendChild(vid);
        } else {
            const iframe = document.createElement('iframe');
            iframe.src = embedSrc;
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
            iframe.allowFullscreen = true;
            iframe.title = title || 'Vidéo ENERCA';
            vw.appendChild(iframe);
        }
        vp.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeVideo() {
        vp.hidden = true;
        vw.innerHTML = '';
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.video-card').forEach(card => {
        card.addEventListener('click', () => {
            openVideo(card.dataset.videoSrc, card.dataset.videoTitle, card.dataset.videoLocal, card.dataset.videoLocalSrc);
        });
    });

    /* ---- Toggle interview échange ---- */
    document.querySelectorAll('.itw-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const block  = document.getElementById(btn.dataset.target);
            const isOpen = btn.getAttribute('aria-expanded') === 'true';
            if (isOpen) {
                block.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
                btn.textContent = "Lire l'échange complet ↓";
            } else {
                block.hidden = false;
                btn.setAttribute('aria-expanded', 'true');
                btn.textContent = 'Masquer l\'échange ↑';
            }
        });
    });

    /* ---- Clavier ---- */
    document.addEventListener('keydown', e => {
        if (!lb.hidden) {
            if (e.key === 'Escape')    closeLightbox();
            if (e.key === 'ArrowLeft') navigateLightbox(-1);
            if (e.key === 'ArrowRight') navigateLightbox(+1);
        }
        if (!vp.hidden && e.key === 'Escape') closeVideo();
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
