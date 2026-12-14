<?php
$pageTitle = 'Réinitialiser le mot de passe — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="auth-wrapper">
    <section class="card auth-card">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
            <a href="<?= $e($baseUrl) ?>login"><?= $e($tr('auth.login_title', 'Connexion')) ?></a> ›
            <span><?= $e($tr('auth.reset_crumb', 'Réinitialisation')) ?></span>
        </nav>
        <h1><?= $e($tr('auth.reset_title', 'Nouveau mot de passe')) ?></h1>
        <p class="muted"><?= $e($tr('auth.reset_sub', 'Choisissez un nouveau mot de passe d’au moins 8 caractères.')) ?></p>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $e($baseUrl) ?>reset-password">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="token" value="<?= $e($resetToken) ?>">
            <div class="field">
                <label for="new_password"><?= $e($tr('auth.reset_title', 'Nouveau mot de passe')) ?></label>
                <input id="new_password" type="password" name="new_password" minlength="8" required>
            </div>
            <div class="field">
                <label for="confirm_password"><?= $e($tr('profile.confirm_pwd', 'Confirmer le mot de passe')) ?></label>
                <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
            </div>
            <div class="actions">
                <button type="submit"><?= $e($tr('auth.save_new_pwd', 'Enregistrer le nouveau mot de passe')) ?></button>
                <a class="button secondary" href="<?= $e($baseUrl) ?>login"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
            </div>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>

