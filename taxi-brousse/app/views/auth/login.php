<?php
/** @var \Closure(mixed): string $e */
/** @var string $baseUrl */
$pageTitle = 'Connexion — Taxi-Brousse';
$errors = is_array($errors ?? null) ? $errors : [];
include __DIR__ . '/../header.php';
?>
<div class="auth-wrapper">
    <section class="card auth-card">
        <h1>Connexion</h1>
        <p class="muted">Accédez à votre espace Taxi-Brousse pour réserver ou gérer les trajets.</p>

        <?php if (isset($errors['global'])): ?>
            <div class="notice error"><?= $e($errors['global']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $e($baseUrl) ?>login">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="<?= $e($email ?? '') ?>" maxlength="254" autocomplete="email" placeholder="exemple@demo.mg" required>
                <?php if (isset($errors['email'])): ?><small><?= $e($errors['email']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
                <?php if (isset($errors['password'])): ?><small><?= $e($errors['password']) ?></small><?php endif; ?>
            </div>
            <div class="checkbox-row">
                <label class="checkbox-label" for="remember_me">
                    <input id="remember_me" type="checkbox" name="remember_me" value="1" <?= !empty($rememberMe) ? 'checked' : '' ?>>
                    <span>Se souvenir de moi</span>
                </label>
                <a href="<?= $e($baseUrl) ?>forgot-password">Mot de passe oublié ?</a>
            </div>
            <div class="actions">
                <button type="submit">Se connecter</button>
                <a class="button secondary" href="<?= $e($baseUrl) ?>register">Créer un compte</a>
            </div>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
