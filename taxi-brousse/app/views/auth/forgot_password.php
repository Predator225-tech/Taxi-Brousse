<?php
$pageTitle = 'Mot de passe oublié — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="auth-wrapper">
    <section class="card auth-card">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
            <a href="<?= $e($baseUrl) ?>login"><?= $e($tr('auth.login_title', 'Connexion')) ?></a> ›
            <span><?= $e($tr('auth.forgot_title', 'Mot de passe oublié')) ?></span>
        </nav>
        <h1><?= $e($tr('auth.forgot_title', 'Mot de passe oublié')) ?></h1>
        <p class="muted"><?= $e($tr('auth.forgot_sub', 'Saisissez l’adresse e-mail de votre compte pour générer un lien de réinitialisation.')) ?></p>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="notice success"><?= $e($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($resetUrl)): ?>
            <div class="notice">
                <?= $e($tr('auth.reset_demo', 'Lien de réinitialisation (mode démonstration) :')) ?>
                <a href="<?= $e($resetUrl) ?>"><strong><?= $e($tr('auth.reset_link', 'Réinitialiser mon mot de passe')) ?></strong></a>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $e($baseUrl) ?>forgot-password">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
            <div class="field">
                <label for="email"><?= $e($tr('profile.email', 'Adresse e-mail')) ?></label>
                <input id="email" type="email" name="email" value="<?= isset($email) ? $e($email) : '' ?>" required>
            </div>
            <div class="actions">
                <button type="submit"><?= $e($tr('auth.send_link', 'Envoyer le lien')) ?></button>
                <a class="button secondary" href="<?= $e($baseUrl) ?>login"><?= $e($tr('auth.back_login', 'Retour à la connexion')) ?></a>
            </div>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>

