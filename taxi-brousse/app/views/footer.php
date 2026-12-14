<?php /** @var \Closure(mixed): string $e */ ?>
</main>
<footer>Taxi-Brousse · <?= isset($tr) && is_callable($tr) ? $e($tr('footer.env', 'Environnement')) : 'Environnement' ?> <?= isset($trVal) && is_callable($trVal) ? $e($trVal(isset($app_env) ? $app_env : 'development')) : $e(isset($app_env) ? $app_env : 'development') ?></footer>
<script nonce="<?= $e($cspNonce ?? '') ?>">
    const offlineBanner = document.getElementById('offline-banner');
    const offlineMessage = document.getElementById('offline-message');
    const retryBtn = document.getElementById('retry-network-btn');
    let pendingForm = null;

    function showOfflineBanner(message) {
        if (!offlineBanner) {
            return;
        }
        if (offlineMessage && message) {
            offlineMessage.textContent = message;
        }
        offlineBanner.hidden = false;
    }

    function hideOfflineBanner() {
        if (offlineBanner) {
            offlineBanner.hidden = true;
        }
    }

    window.addEventListener('offline', () => {
        showOfflineBanner('Connexion réseau perdue : vous êtes hors ligne. Vos saisies sont conservées.');
    });

    window.addEventListener('online', () => {
        hideOfflineBanner();
    });

    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            if (!navigator.onLine) {
                showOfflineBanner('Toujours hors ligne. Vérifiez votre connexion puis réessayez.');
                return;
            }
            hideOfflineBanner();
            if (pendingForm) {
                pendingForm.dataset.submitting = 'false';
                pendingForm.submit();
            } else {
                window.location.reload();
            }
        });
    }

    document.querySelectorAll('form[method="post" i]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!navigator.onLine) {
                event.preventDefault();
                pendingForm = form;
                form.dataset.submitting = 'false';
                showOfflineBanner('Envoi impossible hors ligne. Vos saisies sont conservées ; cliquez sur Réessayer dès le retour du réseau.');
                return;
            }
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
