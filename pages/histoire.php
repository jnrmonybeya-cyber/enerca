<?php
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle       = "Histoire — ENERCA | L'électricité en République centrafricaine";
$pageDescription = "De 1940 à aujourd'hui : la timeline interactive de l'histoire de l'électricité en République centrafricaine et de l'ENERCA.";

/* ---------- Événements de la timeline ---------- */
$evenements = [];
try {
    $stmt = db()->query("SELECT * FROM evenements_histoire ORDER BY ordre ASC, annee_tri ASC");
    $evenements = $stmt->fetchAll();
} catch (Throwable $e) {
    $evenements = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero" style="padding-bottom:56px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div>
            <div class="hero-eyebrow"><span class="dot"></span> 1940 — 2026</div>
            <h1 style="font-size:var(--step-3);">L'histoire de l'électricité<br>en République centrafricaine</h1>
            <p class="hero-lead">Des premiers développements de l'électricité à Bangui jusqu'aux centrales solaires de Sakaï et Danzi : parcourez la chronologie de l'ENERCA et cliquez sur une date pour en découvrir le détail.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">

        <!-- Filtres de période -->
        <div class="flex gap-8" style="flex-wrap:wrap;margin-bottom:40px;">
            <button type="button" class="filter-chip active" data-timeline-filter="all">Toute la période</button>
            <button type="button" class="filter-chip" data-timeline-filter="1940-1999">1940 – 1999</button>
            <button type="button" class="filter-chip" data-timeline-filter="2000-2020">2000 – 2020</button>
            <button type="button" class="filter-chip" data-timeline-filter="2021-2026">2021 – 2026</button>
        </div>

        <?php if (empty($evenements)): ?>
            <div class="alert alert-info">
                La chronologie sera affichée ici dès que la base de données sera initialisée
                (voir <code>database/enerca.sql</code>, table <code>evenements_histoire</code>).
            </div>
        <?php else: ?>
        <div class="timeline-wrap">
            <div class="timeline-track">
                <?php foreach ($evenements as $ev): ?>
                <div class="timeline-item reveal" data-year="<?= (int)$ev['annee_tri'] ?>">
                    <div class="timeline-year"><?= e($ev['date_evenement']) ?></div>
                    <div class="timeline-dot" aria-hidden="true"></div>
                    <div class="timeline-card" tabindex="0" role="button"
                         data-event-id="<?= (int)$ev['id'] ?>"
                         aria-label="Voir le détail : <?= e($ev['titre']) ?>">
                        <h3><?= e($ev['titre']) ?></h3>
                        <p><?= e($ev['description']) ?></p>
                        <div class="timeline-meta">
                            <?php if (!empty($ev['localisation'])): ?><span class="tag">📍 <?= e($ev['localisation']) ?></span><?php endif; ?>
                            <?php if (!empty($ev['puissance'])): ?><span class="tag">⚡ <?= e($ev['puissance']) ?></span><?php endif; ?>
                            <?php if ((int)$ev['a_confirmer'] === 1): ?><span class="badge badge-confirm">À confirmer</span><?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="alert alert-info" style="margin-top:32px;">
            Les dates, puissances et partenaires marqués « à confirmer » constituent une base de travail
            et doivent être vérifiés auprès de l'ENERCA avant toute publication officielle.
        </div>
    </div>
</section>

<!-- ================= MODALE FICHE DÉTAILLÉE ================= -->
<div class="modal-overlay" id="timeline-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="modal-box">
        <div class="modal-header">
            <button type="button" class="modal-close" aria-label="Fermer">✕</button>
            <div class="modal-year"></div>
            <h3 class="modal-title" id="modal-title"></h3>
        </div>
        <div class="modal-body">
            <p class="modal-desc"></p>
            <div class="modal-facts"></div>
        </div>
    </div>
</div>

<script>
    window.ENERCA_TIMELINE = <?= json_encode($evenements, JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php
$extraScripts = [BASE_URL . '/assets/js/timeline.js'];
require_once __DIR__ . '/../includes/footer.php';
?>
