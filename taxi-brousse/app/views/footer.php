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

    // Icône cliquable pour afficher / masquer tous les champs mot de passe
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.parentElement && input.parentElement.classList.contains('password-wrap')) {
            return;
        }
        const wrap = document.createElement('div');
        wrap.className = 'password-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'password-toggle';
        toggle.setAttribute('aria-label', 'Afficher le mot de passe');
        toggle.textContent = '👁';
        toggle.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            toggle.textContent = isHidden ? '🙈' : '👁';
            toggle.setAttribute('aria-label', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
        wrap.appendChild(toggle);
    });
</script>
</body>
</html>
