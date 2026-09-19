    </main>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if (!empty($extraScripts)): foreach ($extraScripts as $src): ?>
<script src="<?= $src ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
