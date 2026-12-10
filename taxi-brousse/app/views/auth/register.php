<?php
$pageTitle = 'Inscription — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="auth-wrapper">
    <section class="card auth-card">
        <h1>Inscription</h1>
        <p class="muted">Créez votre compte voyageur pour réserver vos trajets Taxi-Brousse.</p>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $e($baseUrl) ?>register">
            <div class="field">
                <label for="full_name">Nom complet</label>
                <input id="full_name" type="text" name="full_name" placeholder="Ex: Rakoto Jean" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" placeholder="exemple@mail.com" required>
            </div>
            <div class="field">
                <label for="phone">Téléphone (optionnel)</label>
                <input id="phone" type="text" name="phone" placeholder="Ex: 034 00 000 00">
            </div>
            <div class="field">
                <label for="cin_or_id">CIN / Identifiant (optionnel)</label>
                <input id="cin_or_id" type="text" name="cin_or_id" placeholder="Ex: 101 234 567 890">
            </div>
            <div class="field">
                <label for="address">Adresse (optionnel)</label>
                <input id="address" type="text" name="address" placeholder="Ex: Analakely, Antananarivo">
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div class="actions">
                <button type="submit">Créer mon compte</button>
                <a class="button secondary" href="<?= $e($baseUrl) ?>login">Déjà inscrit ?</a>
            </div>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
