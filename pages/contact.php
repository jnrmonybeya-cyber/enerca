<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle       = "Contact — ENERCA";
$pageDescription = "Contactez l'ENERCA : adresse, téléphone, e-mail et formulaire de contact.";

$succes = false;
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $nom       = trim($_POST['nom'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $categorie = $_POST['categorie'] ?? '';
    $sujet     = trim($_POST['sujet'] ?? '');
    $message   = trim($_POST['message'] ?? '');

    $categoriesValides = ['question_generale','panne','branchement','facturation','reclamation','partenariat'];

    if ($nom === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($categorie, $categoriesValides, true)) {
        $erreur = "Merci de vérifier les champs du formulaire (nom, e-mail valide, catégorie, message).";
    } else {
        // --- Gestion de l'upload photo (optionnel) ---
        $photoPath = null;
        if (!empty($_FILES['photo']['name'])) {
            $file     = $_FILES['photo'];
            $maxSize  = 5 * 1024 * 1024; // 5 Mo
            $typesOk  = ['image/jpeg' => 'jpeg', 'image/jpg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $erreur = "Erreur lors de l'envoi du fichier. Veuillez réessayer.";
            } elseif ($file['size'] > $maxSize) {
                $erreur = "L'image ne doit pas dépasser 5 Mo.";
            } else {
                // Vérification du type MIME réel (pas uniquement l'extension déclarée)
                $finfo    = new finfo(FILEINFO_MIME_TYPE);
                $mimeReel = $finfo->file($file['tmp_name']);

                if (!array_key_exists($mimeReel, $typesOk)) {
                    $erreur = "Format d'image non accepté. Formats autorisés : JPEG, PNG, GIF, WebP.";
                } else {
                    $ext       = $typesOk[$mimeReel];
                    $nomFichier = bin2hex(random_bytes(16)) . '.' . $ext;
                    $dossier   = __DIR__ . '/../assets/uploads/contact/';

                    if (!is_dir($dossier)) {
                        mkdir($dossier, 0755, true);
                    }

                    if (!move_uploaded_file($file['tmp_name'], $dossier . $nomFichier)) {
                        $erreur = "Impossible de sauvegarder l'image. Merci de réessayer.";
                    } else {
                        $photoPath = 'contact/' . $nomFichier;
                    }
                }
            }
        }

        if ($erreur === null) {
            try {
                // Vérifie si la colonne photo existe déjà dans la table
                $colonnes = db()->query("SHOW COLUMNS FROM messages_contact LIKE 'photo'")->fetchAll();
                if (!empty($colonnes)) {
                    $stmt = db()->prepare("INSERT INTO messages_contact (nom, email, telephone, categorie, sujet, message, photo) VALUES (?,?,?,?,?,?,?)");
                    $stmt->execute([$nom, $email, $telephone ?: null, $categorie, $sujet ?: null, $message, $photoPath]);
                } else {
                    $stmt = db()->prepare("INSERT INTO messages_contact (nom, email, telephone, categorie, sujet, message) VALUES (?,?,?,?,?,?)");
                    $stmt->execute([$nom, $email, $telephone ?: null, $categorie, $sujet ?: null, $message]);
                }
                $succes = true;
                journaliser('contact_message_envoye');
            } catch (Throwable $e) {
                $erreur = "Une erreur est survenue lors de l'envoi. Merci de réessayer.";
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero" style="padding-bottom:48px;">
    <div class="hero-inner" style="grid-template-columns:1fr;">
        <div class="hero-eyebrow"><span class="dot"></span> Nous contacter</div>
        <h1 style="font-size:var(--step-3);">Contact</h1>
        <p class="hero-lead">Une question, une panne, une demande de branchement ou de partenariat ? Écrivez-nous.</p>
    </div>
</section>

<section class="section">
    <div class="container grid grid-2" style="gap:48px;align-items:start;">
        <div>
            <div class="card" style="margin-bottom:20px;">
                <h3>Coordonnées</h3>
                <p>📍 Avenue de l'Indépendance, Bangui, République centrafricaine</p>
                <p>📞 +236 XX XX XX XX <span style="color:var(--gray-400);font-size:0.8rem;">(à confirmer)</span></p>
                <p>✉️ contact@enerca.cf <span style="color:var(--gray-400);font-size:0.8rem;">(à confirmer)</span></p>
            </div>
            <div class="card">
                <h4>Catégories de contact</h4>
                <div class="flex gap-8" style="flex-wrap:wrap;margin-top:10px;">
                    <span class="tag">Question générale</span>
                    <span class="tag">Panne</span>
                    <span class="tag">Branchement</span>
                    <span class="tag">Facturation</span>
                    <span class="tag">Réclamation</span>
                    <span class="tag">Partenariat</span>
                </div>
            </div>
        </div>

        <div class="form-card">
            <?php if ($succes): ?>
                <div class="alert alert-success">Votre message a bien été envoyé. L'équipe ENERCA vous répondra dans les meilleurs délais.</div>
            <?php endif; ?>
            <?php if ($erreur): ?>
                <div class="alert alert-error"><?= e($erreur) ?></div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom">Nom complet</label>
                        <input type="text" id="nom" name="nom" class="form-control" required value="<?= e($_POST['nom'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="telephone">Téléphone (facultatif)</label>
                        <input type="tel" id="telephone" name="telephone" class="form-control" value="<?= e($_POST['telephone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="categorie">Catégorie</label>
                        <select id="categorie" name="categorie" class="form-control" required>
                            <option value="">Sélectionner…</option>
                            <option value="question_generale" <?= ($_POST['categorie'] ?? '') === 'question_generale' ? 'selected' : '' ?>>Question générale</option>
                            <option value="panne"             <?= ($_POST['categorie'] ?? '') === 'panne'             ? 'selected' : '' ?>>Panne</option>
                            <option value="branchement"       <?= ($_POST['categorie'] ?? '') === 'branchement'       ? 'selected' : '' ?>>Branchement</option>
                            <option value="facturation"       <?= ($_POST['categorie'] ?? '') === 'facturation'       ? 'selected' : '' ?>>Facturation</option>
                            <option value="reclamation"       <?= ($_POST['categorie'] ?? '') === 'reclamation'       ? 'selected' : '' ?>>Réclamation</option>
                            <option value="partenariat"       <?= ($_POST['categorie'] ?? '') === 'partenariat'       ? 'selected' : '' ?>>Partenariat</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="sujet">Sujet</label>
                    <input type="text" id="sujet" name="sujet" class="form-control" value="<?= e($_POST['sujet'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" class="form-control" required><?= e($_POST['message'] ?? '') ?></textarea>
                </div>

                <!-- Champ upload photo (optionnel) -->
                <div class="form-group">
                    <label for="photo">Photo jointe <span style="color:var(--gray-400);font-size:.85rem;">(facultatif — JPEG, PNG, GIF, WebP · max 5 Mo)</span></label>
                    <div class="upload-zone" id="uploadZone">
                        <input type="file"
                               id="photo"
                               name="photo"
                               accept="image/jpeg,image/png,image/gif,image/webp"
                               class="upload-input"
                               aria-describedby="photoHelp">
                        <div class="upload-placeholder" id="uploadPlaceholder">
                            <span class="upload-icon">📎</span>
                            <span class="upload-label">Cliquer pour choisir une image<br><small>ou glisser-déposer ici</small></span>
                        </div>
                        <div class="upload-preview" id="uploadPreview" style="display:none;">
                            <img id="uploadPreviewImg" src="" alt="Aperçu" style="max-height:180px;border-radius:8px;object-fit:contain;">
                            <button type="button" class="upload-remove" id="uploadRemove" aria-label="Supprimer l'image">✕</button>
                        </div>
                    </div>
                    <p id="photoHelp" style="font-size:.8rem;color:var(--gray-400);margin-top:4px;">Vous pouvez joindre une photo illustrant votre demande (panne, installation…).</p>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Envoyer le message</button>
            </form>
        </div>
    </div>
</section>

<style>
/* Zone d'upload */
.upload-zone {
    position: relative;
    border: 2px dashed var(--border);
    border-radius: var(--radius-md);
    background: var(--gray-50);
    transition: border-color .2s, background .2s;
    cursor: pointer;
    min-height: 100px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.upload-zone:hover,
.upload-zone.drag-over {
    border-color: var(--blue-600);
    background: #eff6ff;
}
.upload-input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}
.upload-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 20px;
    text-align: center;
    color: var(--gray-500);
    pointer-events: none;
}
.upload-icon { font-size: 2rem; }
.upload-label { font-size: .88rem; line-height: 1.4; }
.upload-preview {
    position: relative;
    padding: 12px;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.upload-remove {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(0,0,0,.55);
    color: #fff;
    border: none;
    border-radius: 50%;
    width: 26px; height: 26px;
    font-size: .85rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 3;
}
.upload-remove:hover { background: #dc2626; }
</style>

<script>
(function () {
    const input       = document.getElementById('photo');
    const zone        = document.getElementById('uploadZone');
    const placeholder = document.getElementById('uploadPlaceholder');
    const preview     = document.getElementById('uploadPreview');
    const previewImg  = document.getElementById('uploadPreviewImg');
    const removeBtn   = document.getElementById('uploadRemove');

    function showPreview(file) {
        if (!file || !file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            previewImg.src = e.target.result;
            placeholder.style.display = 'none';
            preview.style.display     = 'flex';
        };
        reader.readAsDataURL(file);
    }

    function resetUpload() {
        input.value       = '';
        previewImg.src    = '';
        preview.style.display     = 'none';
        placeholder.style.display = 'flex';
    }

    input.addEventListener('change', function () {
        if (this.files && this.files[0]) showPreview(this.files[0]);
    });

    removeBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        resetUpload();
    });

    // Drag & drop visual feedback
    zone.addEventListener('dragover', function (e) {
        e.preventDefault();
        zone.classList.add('drag-over');
    });
    zone.addEventListener('dragleave', function () {
        zone.classList.remove('drag-over');
    });
    zone.addEventListener('drop', function (e) {
        e.preventDefault();
        zone.classList.remove('drag-over');
        const file = e.dataTransfer.files[0];
        if (file) {
            // Assign file to the input via DataTransfer
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            showPreview(file);
        }
    });
}());
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
