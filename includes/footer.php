</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">

            <!-- Colonne 1 : Marque -->
            <div class="footer-col footer-brand">
                <a href="<?= BASE_URL ?>/index.php" class="footer-logo-link" aria-label="ENERCA — Accueil">
                    <img src="<?= BASE_URL ?>/assets/images/logo-enerca-white.svg"
                         alt="Logo ENERCA — Énergie Centrafricaine"
                         class="footer-logo" width="180" height="52">
                </a>
                <p>L'entreprise nationale chargée de la production, du transport et de la distribution de l'électricité en République centrafricaine.</p>
                <div class="social-row" aria-label="Réseaux sociaux ENERCA">
                    <a href="http://www.facebook.com/10007182147036/" aria-label="Facebook" target="_blank" rel="noopener">f</a>
                    <a href="#" aria-label="X / Twitter">x</a>
                    <a href="#" aria-label="LinkedIn">in</a>
                    <a href="#" aria-label="YouTube">▶</a>
                </div>
            </div>

            <!-- Colonne 2 : L'ENERCA -->
            <div class="footer-col">
                <h4>L'ENERCA</h4>
                <a href="<?= BASE_URL ?>/pages/enerca.php">Présentation</a>
                <a href="<?= BASE_URL ?>/pages/gouvernance.php">Gouvernance</a>
                <a href="<?= BASE_URL ?>/pages/metiers.php">Nos métiers</a>
                <a href="<?= BASE_URL ?>/pages/histoire.php">Histoire</a>
                <a href="<?= BASE_URL ?>/pages/infrastructures.php">Infrastructures</a>
                <a href="<?= BASE_URL ?>/pages/projets.php">Projets</a>
            </div>

            <!-- Colonne 3 : Ressources -->
            <div class="footer-col">
                <h4>Ressources</h4>
                <a href="<?= BASE_URL ?>/pages/actualites.php">Actualités</a>
                <a href="<?= BASE_URL ?>/pages/media.php">Média &amp; galerie</a>
                <a href="<?= BASE_URL ?>/pages/tableau-de-bord.php">L'électricité en chiffres</a>
                <a href="<?= BASE_URL ?>/pages/documentation.php">Documentation</a>
                <a href="<?= BASE_URL ?>/pages/partenaires.php">Partenaires</a>
                <a href="<?= BASE_URL ?>/pages/branchement.php">Demande de branchement</a>
            </div>

        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> ENERCA — Énergie Centrafricaine. Tous droits réservés.</span>
            <span class="footer-legal">
                <a href="<?= BASE_URL ?>/pages/mentions-legales.php">Mentions légales</a>
                <a href="<?= BASE_URL ?>/pages/confidentialite.php">Politique de confidentialité</a>
                <a href="<?= BASE_URL ?>/pages/contact.php">Contact</a>
            </span>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/main.js" defer></script>
<?php if (!empty($extraScripts)): foreach ($extraScripts as $src):
    /* Leaflet CDN → crossorigin + defer pour ne pas bloquer le rendu */
    $isExternal = str_starts_with($src, 'http://') || str_starts_with($src, 'https://');
    $attrs = $isExternal ? ' crossorigin defer' : ' defer';
?>
<script src="<?= $src ?>"<?= $attrs ?>></script>
<?php endforeach; endif; ?>
</body>
</html>
