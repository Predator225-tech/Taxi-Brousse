<?php
/** @var \Closure(mixed): string $e */
/** @var string $baseUrl */
$pageTitle = 'Inscription — Taxi-Brousse';
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
include __DIR__ . '/../header.php';
?>
<div class="auth-wrapper">
    <section class="card auth-card">
        <h1><?= $e($tr('auth.register_title', 'Inscription')) ?></h1>
        <p class="muted"><?= $e($tr('auth.register_sub', 'Créez votre compte voyageur pour réserver vos trajets Taxi-Brousse.')) ?></p>

        <?php if (isset($errors['global'])): ?>
            <div class="notice error"><?= $e($errors['global']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $e($baseUrl) ?>register">
            <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
            <div class="field">
                <label for="full_name"><?= $e($tr('profile.name', 'Nom complet')) ?></label>
                <input id="full_name" type="text" name="full_name" value="<?= isset($values['full_name']) ? $e($values['full_name']) : '' ?>" maxlength="150" autocomplete="name" placeholder="Ex: Rakoto Jean" required>
                <?php if (isset($errors['full_name'])): ?><small><?= $e($errors['full_name']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="email"><?= $e($tr('profile.email', 'Adresse e-mail')) ?></label>
                <input id="email" type="email" name="email" value="<?= isset($values['email']) ? $e($values['email']) : '' ?>" maxlength="254" autocomplete="email" placeholder="exemple@mail.com" required>
                <?php if (isset($errors['email'])): ?><small><?= $e($errors['email']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="phone"><?= $e($tr('bookings.phone_opt', 'Téléphone (optionnel)')) ?></label>
                <input id="phone" type="tel" name="phone" value="<?= isset($values['phone']) ? $e($values['phone']) : '' ?>" maxlength="32" autocomplete="tel" placeholder="Ex: 034 00 000 00">
                <?php if (isset($errors['phone'])): ?><small><?= $e($errors['phone']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="cin_or_id"><?= $e($tr('bookings.cin_opt', 'CIN / Identifiant (optionnel)')) ?></label>
                <input id="cin_or_id" type="text" name="cin_or_id" value="<?= isset($values['cin_or_id']) ? $e($values['cin_or_id']) : '' ?>" maxlength="64" placeholder="Ex: 101 234 567 890">
                <?php if (isset($errors['cin_or_id'])): ?><small><?= $e($errors['cin_or_id']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="address"><?= $e($tr('auth.address_opt', 'Adresse (optionnel)')) ?></label>
                <input id="address" type="text" name="address" value="<?= isset($values['address']) ? $e($values['address']) : '' ?>" maxlength="255" autocomplete="street-address" placeholder="Ex: Analakely, Antananarivo">
                <?php if (isset($errors['address'])): ?><small><?= $e($errors['address']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="password"><?= $e($tr('auth.password', 'Mot de passe')) ?></label>
                <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
                <?php if (isset($errors['password'])): ?><small><?= $e($errors['password']) ?></small><?php endif; ?>
            </div>
            <div class="actions">
                <button type="submit"><?= $e($tr('auth.register_btn', 'Créer mon compte')) ?></button>
                <a class="button secondary" href="<?= $e($baseUrl) ?>login"><?= $e($tr('auth.already', 'Déjà inscrit ?')) ?></a>
            </div>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
