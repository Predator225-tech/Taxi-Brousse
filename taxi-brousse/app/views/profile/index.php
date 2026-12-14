<?php
$pageTitle = 'Mon profil — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="form-shell">
    <section class="card">
        <h1><?= $e($tr('profile.title', 'Mon profil')) ?></h1>
        <p class="muted">
            <?= $e($tr('profile.role', 'Rôle actuel')) ?> : <strong><?= $e($tr('role.' . $user['role'], (string) $user['role'])) ?></strong>
            · <?= $e($tr('accounts.col_email', 'Email')) ?> :
            <?php if (!empty($user['email_verified_at'])): ?>
                <span class="badge success"><?= $e($tr('profile.verified', 'Vérifié')) ?></span>
            <?php else: ?>
                <span class="badge danger"><?= $e($tr('profile.unverified', 'Non vérifié')) ?></span>
            <?php endif; ?>
        </p>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="notice success"><?= $e($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($demoVerifyUrl)): ?>
            <div class="notice">
                <?= $e($tr('profile.verify_demo', 'Lien de vérification simulé (voir aussi app/log/mail.log) :')) ?>
                <a href="<?= $e($demoVerifyUrl) ?>"><strong><?= $e($tr('profile.confirm_email', 'Confirmer mon adresse e-mail')) ?></strong></a>
            </div>
        <?php endif; ?>

        <?php if (empty($user['email_verified_at']) || !empty($user['pending_email'])): ?>
            <div class="notice">
                <?php if (!empty($user['pending_email'])): ?>
                    <?= $e($tr('profile.pending_email', 'Changement d’adresse en attente :')) ?> <strong><?= $e($user['pending_email']) ?></strong> <?= $e($tr('profile.pending_email_note', '(votre ancienne adresse reste active jusqu’à confirmation).')) ?>
                <?php else: ?>
                    <?= $e($tr('profile.unverified_note', 'Votre adresse e-mail n’est pas encore vérifiée. La création de réservations est bloquée tant qu’elle n’est pas confirmée.')) ?>
                <?php endif; ?>
                <form method="post" action="<?= $e($baseUrl) ?>resend-verification" class="actions">
                    <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                    <button type="submit" class="button secondary"><?= $e($tr('profile.resend_verify', 'Renvoyer le lien de vérification')) ?></button>
                </form>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('profile.sec_info', '1. Informations personnelles')) ?></p>
            <form method="post" action="<?= $e($baseUrl) ?>profile">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="full_name"><?= $e($tr('profile.name', 'Nom complet')) ?></label>
                        <input id="full_name" type="text" name="full_name" value="<?= $e($user['full_name']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="email"><?= $e($tr('profile.email', 'Adresse e-mail')) ?></label>
                        <input id="email" type="email" name="email" value="<?= $e($user['email']) ?>" required>
                    </div>
                </div>
                <button type="submit"><?= $e($tr('profile.save_info', 'Enregistrer mes informations')) ?></button>
            </form>
        </div>

        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('profile.sec_pwd', '2. Changer de mot de passe')) ?></p>
            <form method="post" action="<?= $e($baseUrl) ?>profile/password">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="field">
                    <label for="current_password"><?= $e($tr('profile.cur_pwd', 'Ancien mot de passe')) ?></label>
                    <input id="current_password" type="password" name="current_password" required>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="new_password"><?= $e($tr('profile.new_pwd', 'Nouveau mot de passe (min. 8 car.)')) ?></label>
                        <input id="new_password" type="password" name="new_password" minlength="8" required>
                    </div>
                    <div class="field">
                        <label for="confirm_password"><?= $e($tr('profile.confirm_pwd', 'Confirmer le nouveau mot de passe')) ?></label>
                        <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
                    </div>
                </div>
                <button type="submit"><?= $e($tr('profile.save_pwd', 'Mettre à jour le mot de passe')) ?></button>
            </form>
        </div>

        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('profile.sec_prefs', '3. Préférences (langue et notifications)')) ?></p>
            <form method="post" action="<?= $e($baseUrl) ?>profile/preferences">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <div class="field">
                    <label for="language"><?= $e($tr('profile.lang_label', 'Langue de l’interface')) ?></label>
                    <select id="language" name="language">
                        <option value="fr" <?= (isset($prefs['language']) && $prefs['language'] === 'fr') ? 'selected' : '' ?>>Français (FR)</option>
                        <option value="en" <?= (isset($prefs['language']) && $prefs['language'] === 'en') ? 'selected' : '' ?>>English (EN)</option>
                    </select>
                </div>
                <div class="checkbox-row">
                    <label class="checkbox-label" for="notifications_enabled">
                        <input
                            id="notifications_enabled"
                            type="checkbox"
                            name="notifications_enabled"
                            value="1"
                            <?= (!isset($prefs['notifications_enabled']) || (int) $prefs['notifications_enabled'] === 1) ? 'checked' : '' ?>
                        >
                        <span><?= $e($tr('profile.notif_label', 'Activer les notifications (e-mails simulés et alertes)')) ?></span>
                    </label>
                </div>
                <button type="submit"><?= $e($tr('profile.save_prefs', 'Enregistrer mes préférences')) ?></button>
            </form>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>