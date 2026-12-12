<?php /** @var \Closure(mixed): string $e */ ?>
</main>
<footer>Taxi-Brousse · Environnement <?= $e($app_env ?? 'development') ?></footer>
<script nonce="<?= $e($cspNonce ?? '') ?>">
    document.querySelectorAll('form[method="post" i]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
                button.disabled = true;
            });
        });
    });
</script>
</body>
</html>
