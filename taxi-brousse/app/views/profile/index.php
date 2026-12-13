<?php
$pageTitle = 'Mon profil — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="form-shell">
    <section class="card">
        <h1>Mon profil</h1>
        <p class="muted">Rôle actuel : <strong><?= $e($user['role']) ?></strong> (non modifiable ici)</p>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="notice success"><?= $e($success) ?></div>
        <?php endif; ?>

        <div class="form-section">
            <p class="form-section-title">1. Informations personnelles</p>
            <form method="post" action="<?= $e($baseUrl) ?>profile">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="full_name">Nom complet</label>
                        <input id="full_name" type="text" name="full_name" value="<?= $e($user['full_name']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input id="email" type="email" name="email" value="<?= $e($user['email']) ?>" required>
                    </div>
                </div>
                <button type="submit">Enregistrer mes informations</button>
            </form>
        </div>

        <div class="form-section">
            <p class="form-section-title">2. Changer de mot de passe</p>
            <form method="post" action="<?= $e($baseUrl) ?>profile/password">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="field">
                    <label for="current_password">Ancien mot de passe</label>
                    <input id="current_password" type="password" name="current_password" required>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="new_password">Nouveau mot de passe (min. 8 car.)</label>
                        <input id="new_password" type="password" name="new_password" minlength="8" required>
                    </div>
                    <div class="field">
                        <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                        <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
                    </div>
                </div>
                <button type="submit">Mettre à jour le mot de passe</button>
            </form>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>