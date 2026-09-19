<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/inc_auth_admin.php';



$activeMenu = 'medias';

/* ------------------------------------------------------------------ */
/* Listes de référence                                                  */
/* ------------------------------------------------------------------ */
$albumsDisponibles = ['Boali', 'Sakaï 1', 'Danzi', 'Sakaï 2', 'Bangui', 'Équipes ENERCA', 'Événements', 'Autre'];
$typesLabels = ['photo' => '🖼 Photo', 'video' => '🎬 Vidéo', 'interview' => '🎤 Interview'];

$erreur  = null;
$succes  = null;
$action  = $_GET['action'] ?? 'liste';

/* ------------------------------------------------------------------ */
/* SUPPRESSION                                                           */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'supprimer') {
    csrf_verify();
    try {
        $stmt = db()->prepare("SELECT fichier, miniature FROM medias WHERE id = ?");
        $stmt->execute([(int)$_POST['id']]);
        $media = $stmt->fetch();
        db()->prepare("DELETE FROM medias WHERE id = ?")->execute([(int)$_POST['id']]);
        if ($media) {
            foreach (['fichier', 'miniature'] as $col) {
                if (!empty($media[$col])) {
                    $f = __DIR__ . '/../' . $media[$col];
                    if (is_file($f)) @unlink($f);
                }
            }
        }
        journaliser('media_supprime', $adminCourant['id']);
    } catch (Throwable $e) {}
    header('Location: ' . BASE_URL . '/admin/medias.php'); exit;
}

/* ------------------------------------------------------------------ */
/* AJOUT                                                                 */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'enregistrer') {
    csrf_verify();

    $type     = $_POST['type']    ?? '';
    $album    = trim($_POST['album_select'] === '__autre' ? ($_POST['album_custom'] ?? '') : ($_POST['album_select'] ?? ''));
    $titre    = trim($_POST['titre']    ?? '');
    $legende  = trim($_POST['legende']  ?? '');
    $contexte = trim($_POST['contexte'] ?? '');
    $resume   = trim($_POST['resume']   ?? '');
    $echange  = trim($_POST['echange']  ?? '');

    if (!isset($typesLabels[$type])) {
        $erreur = "Type de média invalide."; $action = 'nouveau';
    } elseif ($album === '') {
        $erreur = "Merci de préciser un album ou une catégorie."; $action = 'nouveau';
    } elseif ($type === 'photo' || $type === 'interview') {
        /* ---- Upload fichier image ---- */
        if (empty($_FILES['fichier_image']['name']) || $_FILES['fichier_image']['error'] === UPLOAD_ERR_NO_FILE) {
            $erreur = "Merci de sélectionner un fichier image."; $action = 'nouveau';
        } else {
            $tailleMax = 10 * 1024 * 1024; // 10 Mo
            $extOk     = ['jpg','jpeg','png','gif','webp'];
            $mimesOk   = ['image/jpeg','image/png','image/gif','image/webp'];
            $ext       = strtolower(pathinfo($_FILES['fichier_image']['name'], PATHINFO_EXTENSION));
            $mime      = function_exists('mime_content_type') ? mime_content_type($_FILES['fichier_image']['tmp_name']) : 'image/jpeg';

            if ($_FILES['fichier_image']['error'] !== UPLOAD_ERR_OK) {
                $erreur = "Erreur lors du téléversement (code " . $_FILES['fichier_image']['error'] . ")."; $action = 'nouveau';
            } elseif ($_FILES['fichier_image']['size'] > $tailleMax) {
                $erreur = "Image trop lourde (max 10 Mo)."; $action = 'nouveau';
            } elseif (!in_array($ext, $extOk) || !in_array($mime, $mimesOk)) {
                $erreur = "Format non accepté. Utilisez JPG, PNG, GIF ou WebP."; $action = 'nouveau';
            } else {
                $dossier = __DIR__ . '/../assets/uploads/medias/';
                if (!is_dir($dossier)) mkdir($dossier, 0755, true);
                $nomFichier = bin2hex(random_bytes(10)) . '.' . $ext;
                if (move_uploaded_file($_FILES['fichier_image']['tmp_name'], $dossier . $nomFichier)) {
                    try {
                        $stmt = db()->prepare("INSERT INTO medias (type, album, titre, fichier, legende, contexte, resume, echange) VALUES (?,?,?,?,?,?,?,?)");
                        $stmt->execute([$type, $album, $titre ?: null, 'assets/uploads/medias/' . $nomFichier, $legende ?: null, $contexte ?: null, $resume ?: null, $echange ?: null]);
                        journaliser('media_ajoute', $adminCourant['id']);
                        header('Location: ' . BASE_URL . '/admin/medias.php?success=1'); exit;
                    } catch (Throwable $e) {
                        $erreur = "Enregistrement impossible : " . $e->getMessage(); $action = 'nouveau';
                    }
                } else {
                    $erreur = "Le fichier n'a pas pu être sauvegardé."; $action = 'nouveau';
                }
            }
        }
    } elseif ($type === 'video') {
        /* ---- Vidéo : URL YouTube/Vimeo OU upload fichier ---- */
        $urlVideo = trim($_POST['url_video'] ?? '');
        if (!empty($urlVideo)) {
            /* URL externe */
            if (!filter_var($urlVideo, FILTER_VALIDATE_URL)) {
                $erreur = "L'URL de la vidéo est invalide."; $action = 'nouveau';
            } else {
                try {
                    $stmt = db()->prepare("INSERT INTO medias (type, album, titre, fichier, legende) VALUES (?,?,?,?,?)");
                    $stmt->execute([$type, $album, $titre ?: null, $urlVideo, $legende ?: null]);
                    journaliser('media_ajoute', $adminCourant['id']);
                    header('Location: ' . BASE_URL . '/admin/medias.php?success=1'); exit;
                } catch (Throwable $e) {
                    $erreur = "Enregistrement impossible : " . $e->getMessage(); $action = 'nouveau';
                }
            }
        } elseif (!empty($_FILES['fichier_video']['name'])) {
            /* Fichier vidéo uploadé */
            $tailleMax = 200 * 1024 * 1024; // 200 Mo
            $extOk     = ['mp4','webm','ogg','mov'];
            $ext  = strtolower(pathinfo($_FILES['fichier_video']['name'], PATHINFO_EXTENSION));
            $mime = function_exists('mime_content_type') ? mime_content_type($_FILES['fichier_video']['tmp_name']) : 'video/mp4';

            if ($_FILES['fichier_video']['error'] !== UPLOAD_ERR_OK) {
                $erreur = "Erreur de téléversement (code " . $_FILES['fichier_video']['error'] . ")."; $action = 'nouveau';
            } elseif ($_FILES['fichier_video']['size'] > $tailleMax) {
                $erreur = "Vidéo trop lourde (max 200 Mo). Préférez une URL YouTube."; $action = 'nouveau';
            } elseif (!in_array($ext, $extOk)) {
                $erreur = "Format vidéo non accepté (MP4, WebM, OGG, MOV)."; $action = 'nouveau';
            } else {
                $dossier = __DIR__ . '/../assets/uploads/medias/';
                if (!is_dir($dossier)) mkdir($dossier, 0755, true);
                $nomFichier = bin2hex(random_bytes(10)) . '.' . $ext;
                if (move_uploaded_file($_FILES['fichier_video']['tmp_name'], $dossier . $nomFichier)) {
                    try {
                        $stmt = db()->prepare("INSERT INTO medias (type, album, titre, fichier, legende) VALUES (?,?,?,?,?)");
                        $stmt->execute([$type, $album, $titre ?: null, 'assets/uploads/medias/' . $nomFichier, $legende ?: null]);
                        journaliser('media_ajoute', $adminCourant['id']);
                        header('Location: ' . BASE_URL . '/admin/medias.php?success=1'); exit;
                    } catch (Throwable $e) {
                        $erreur = "Enregistrement impossible : " . $e->getMessage(); $action = 'nouveau';
                    }
                } else {
                    $erreur = "Fichier non sauvegardé."; $action = 'nouveau';
                }
            }
        } else {
            $erreur = "Renseignez une URL YouTube/Vimeo ou sélectionnez un fichier vidéo."; $action = 'nouveau';
        }
    }
}

/* ------------------------------------------------------------------ */
/* Lecture liste                                                         */
/* ------------------------------------------------------------------ */
$liste = [];
$filtre = $_GET['filtre'] ?? 'tous';
try {
    if ($filtre !== 'tous' && isset($typesLabels[$filtre])) {
        $stmt = db()->prepare("SELECT * FROM medias WHERE type = ? ORDER BY created_at DESC");
        $stmt->execute([$filtre]);
    } else {
        $stmt = db()->query("SELECT * FROM medias ORDER BY created_at DESC");
    }
    $liste = $stmt->fetchAll();
} catch (Throwable $e) { $liste = []; }

$pageTitle = $action === 'nouveau' ? 'Ajouter un média' : 'Médiathèque';
require_once __DIR__ . '/inc_layout_top.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">✅ Média ajouté avec succès.</div>
<?php endif; ?>
<?php if ($erreur): ?>
    <div class="alert alert-error">❌ <?= e($erreur) ?></div>
<?php endif; ?>

<!-- ============================================================ -->
<!-- FORMULAIRE D'AJOUT                                            -->
<!-- ============================================================ -->
<?php if ($action === 'nouveau'): ?>
<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Ajouter un média</h3>
        <a href="<?= BASE_URL ?>/admin/medias.php" class="btn btn-ghost btn-sm">← Retour</a>
    </div>

    <form method="post" enctype="multipart/form-data" id="form-media">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="enregistrer">

        <!-- Type -->
        <div class="form-group">
            <label>Type de média <span style="color:var(--danger)">*</span></label>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <?php foreach ($typesLabels as $k => $l): ?>
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:normal;">
                        <input type="radio" name="type" value="<?= $k ?>"
                            <?= ($_POST['type'] ?? 'photo') === $k ? 'checked' : '' ?>
                            onchange="updateForm(this.value)">
                        <?= $l ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Album -->
        <div class="form-row">
            <div class="form-group">
                <label>Album / Catégorie <span style="color:var(--danger)">*</span></label>
                <select name="album_select" class="form-control" onchange="toggleAlbumCustom(this.value)">
                    <?php foreach ($albumsDisponibles as $alb): ?>
                        <option value="<?= e($alb) ?>" <?= ($_POST['album_select'] ?? '') === $alb ? 'selected' : '' ?>><?= e($alb) ?></option>
                    <?php endforeach; ?>
                    <option value="__autre" <?= ($_POST['album_select'] ?? '') === '__autre' ? 'selected' : '' ?>>Autre…</option>
                </select>
            </div>
            <div class="form-group" id="album-custom-wrap" style="display:none;">
                <label>Nom de l'album personnalisé</label>
                <input type="text" name="album_custom" class="form-control" placeholder="ex : Conférence 2026"
                       value="<?= e($_POST['album_custom'] ?? '') ?>">
            </div>
        </div>

        <!-- Titre / Légende -->
        <div class="form-row">
            <div class="form-group">
                <label>Titre</label>
                <input type="text" name="titre" class="form-control" placeholder="Nom de la personne interviewée ou titre"
                       value="<?= e($_POST['titre'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Légende / Fonction</label>
                <input type="text" name="legende" class="form-control" placeholder="ex : Directeur technique, ENERCA"
                       value="<?= e($_POST['legende'] ?? '') ?>">
            </div>
        </div>

        <!-- Fichier image (photo / interview) -->
        <div class="form-group" id="zone-image">
            <label>Photo de la personne interviewée <span style="color:var(--danger)">*</span></label>
            <input type="file" name="fichier_image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
            <p class="form-hint">JPG, PNG, GIF ou WebP — 10 Mo max. Photo portrait recommandée.</p>
        </div>

        <!-- Champs spécifiques interview -->
        <div id="zone-interview-fields">
            <div class="form-group">
                <label>Contexte de l'interview</label>
                <textarea name="contexte" class="form-control" rows="3"
                          placeholder="Présentez brièvement le contexte : événement, lieu, date, raison de l'interview…"><?= e($_POST['contexte'] ?? '') ?></textarea>
                <p class="form-hint">Sera affiché en introduction, avant le résumé.</p>
            </div>
            <div class="form-group">
                <label>Résumé de l'interview</label>
                <textarea name="resume" class="form-control" rows="4"
                          placeholder="Résumez en quelques phrases les points clés abordés…"><?= e($_POST['resume'] ?? '') ?></textarea>
                <p class="form-hint">Synthèse des principaux points évoqués.</p>
            </div>
            <div class="form-group">
                <label>Échange (questions / réponses)</label>
                <textarea name="echange" class="form-control" rows="10"
                          placeholder="Q : Quelle est votre mission à l'ENERCA ?&#10;R : Je suis responsable de…&#10;&#10;Q : Quels sont les défis actuels ?&#10;R : …"><?= e($_POST['echange'] ?? '') ?></textarea>
                <p class="form-hint">Format libre. Commencez chaque ligne par <code>Q :</code> ou <code>R :</code> pour un rendu automatique question/réponse.</p>
            </div>
        </div>

        <!-- Vidéo : URL ou fichier -->
        <div id="zone-video" style="display:none;">
            <div class="form-group">
                <label>URL YouTube / Vimeo</label>
                <input type="url" name="url_video" class="form-control"
                       placeholder="https://www.youtube.com/watch?v=..."
                       value="<?= e($_POST['url_video'] ?? '') ?>">
                <p class="form-hint">Recommandé. Coller le lien YouTube ou Vimeo.</p>
            </div>
            <p style="text-align:center;color:var(--text-muted);margin:8px 0;">— ou téléverser un fichier vidéo —</p>
            <div class="form-group">
                <label>Fichier vidéo local</label>
                <input type="file" name="fichier_video" class="form-control" accept="video/mp4,video/webm,video/ogg,video/quicktime">
                <p class="form-hint">MP4, WebM — 200 Mo max. Préférez YouTube pour les grandes tailles.</p>
            </div>
        </div>

        <div class="flex gap-8" style="margin-top:8px;">
            <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
            <a href="<?= BASE_URL ?>/admin/medias.php" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</div>

<script>
function updateForm(type) {
    document.getElementById('zone-image').style.display = (type === 'photo' || type === 'interview') ? '' : 'none';
    document.getElementById('zone-interview-fields').style.display = (type === 'interview') ? '' : 'none';
    document.getElementById('zone-video').style.display = (type === 'video') ? '' : 'none';
}
function toggleAlbumCustom(val) {
    document.getElementById('album-custom-wrap').style.display = (val === '__autre') ? '' : 'none';
}
// Init à l'affichage
updateForm(document.querySelector('input[name="type"]:checked')?.value ?? 'photo');
toggleAlbumCustom(document.querySelector('select[name="album_select"]')?.value ?? '');
</script>

<?php else: /* ---- LISTE ---- */ ?>

<div class="admin-panel">
    <div class="admin-panel-head">
        <h3 style="margin:0;">Médiathèque
            <span style="font-size:0.8rem;font-weight:400;color:var(--text-muted);margin-left:8px;"><?= count($liste) ?> média<?= count($liste) > 1 ? 's' : '' ?></span>
        </h3>
        <a href="?action=nouveau" class="btn btn-primary btn-sm">+ Ajouter un média</a>
    </div>

    <!-- Filtres -->
    <div style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;">
        <?php
        $filtres = ['tous' => 'Tous', 'photo' => '🖼 Photos', 'video' => '🎬 Vidéos', 'interview' => '🎤 Interviews'];
        foreach ($filtres as $fk => $fl):
        ?>
            <a href="?filtre=<?= $fk ?>" class="btn btn-sm <?= $filtre === $fk ? 'btn-primary' : 'btn-ghost' ?>"><?= $fl ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($liste)): ?>
        <p style="color:var(--gray-400);">Aucun média dans la médiathèque.</p>
    <?php else: ?>
        <div class="media-admin-grid">
            <?php foreach ($liste as $m): ?>
                <?php
                $isImg   = in_array($m['type'], ['photo', 'interview']);
                $isVideo = $m['type'] === 'video';
                $isUrl   = filter_var($m['fichier'], FILTER_VALIDATE_URL);
                ?>
                <div class="media-admin-card">
                    <div class="media-admin-thumb">
                        <?php if ($isImg): ?>
                            <img src="<?= BASE_URL . '/' . e($m['fichier']) ?>"
                                 alt="<?= e($m['titre'] ?? $m['legende'] ?? '') ?>"
                                 width="320" height="180"
                                 loading="lazy">
                        <?php elseif ($isVideo && $isUrl): ?>
                            <?php
                            $ytId = null;
                            if (preg_match('/(?:youtu\.be\/|v=)([a-zA-Z0-9_-]{11})/', $m['fichier'], $ytm)) $ytId = $ytm[1];
                            ?>
                            <?php if ($ytId): ?>
                                <img src="https://img.youtube.com/vi/<?= e($ytId) ?>/mqdefault.jpg"
                                     alt="<?= e($m['titre'] ?? '') ?>"
                                     width="320" height="180"
                                     loading="lazy">
                                <div class="media-play-icon">▶</div>
                            <?php else: ?>
                                <div class="media-no-thumb">🎬</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="media-no-thumb">🎬</div>
                        <?php endif; ?>
                    </div>
                    <div class="media-admin-info">
                        <span class="tag"><?= e($typesLabels[$m['type']] ?? $m['type']) ?></span>
                        <span class="tag" style="background:var(--gray-100);"><?= e($m['album']) ?></span>
                        <?php if ($m['titre']): ?>
                            <strong style="display:block;margin-top:6px;font-size:0.88rem;"><?= e($m['titre']) ?></strong>
                        <?php endif; ?>
                        <?php if ($m['legende']): ?>
                            <span style="font-size:0.8rem;color:var(--text-muted);"><?= e($m['legende']) ?></span>
                        <?php endif; ?>
                        <div style="font-size:0.75rem;color:var(--gray-400);margin-top:4px;">
                            <?= date('d/m/Y', strtotime($m['created_at'])) ?>
                        </div>
                    </div>
                    <div class="media-admin-actions">
                        <a href="<?= $isUrl ? e($m['fichier']) : BASE_URL . '/' . e($m['fichier']) ?>"
                           target="_blank" class="btn btn-sm btn-ghost">Voir</a>
                        <form method="post" onsubmit="return confirm('Supprimer ce média ?');" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="supprimer">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="btn btn-sm" style="color:var(--danger);border-color:#f3caca;">Supprimer</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.media-admin-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
}
.media-admin-card {
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    overflow: hidden;
    background: var(--white);
    display: flex;
    flex-direction: column;
}
.media-admin-thumb {
    aspect-ratio: 16/9;
    background: var(--gray-100);
    overflow: hidden;
    position: relative;
}
.media-admin-thumb img {
    width: 100%;
    height: 100%;
    aspect-ratio: 16 / 9; /* réserve l'espace avant chargement → réduit le CLS */
    object-fit: cover;
}
.media-no-thumb {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    font-size: 2.5rem;
    color: var(--gray-400);
}
.media-play-icon {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: #fff;
    background: rgba(0,0,0,0.3);
}
.media-admin-info {
    padding: 10px 12px 6px;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.media-admin-actions {
    padding: 8px 12px 10px;
    display: flex;
    gap: 6px;
    border-top: 1px solid var(--border);
}
</style>

<?php endif; ?>

<?php require_once __DIR__ . '/inc_layout_bottom.php'; ?>
