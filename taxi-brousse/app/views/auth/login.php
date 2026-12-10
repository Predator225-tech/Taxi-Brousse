<?php
$pageTitle = 'Connexion — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="auth-wrapper">
    <section class="card auth-card">
        <h1>Connexion</h1>
        <p class="muted">Accédez à votre espace Taxi-Brousse pour réserver ou gérer les trajets.</p>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $e($baseUrl) ?>login">
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" placeholder="exemple@demo.mg" required>
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div class="actions">
                <button type="submit">Se connecter</button>
                <a class="button secondary" href="<?= $e($baseUrl) ?>register">Créer un compte</a>
            </div>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
