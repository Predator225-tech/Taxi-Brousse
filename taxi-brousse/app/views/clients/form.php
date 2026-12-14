<?php
/** @var \Closure(mixed): string $e */
$pageTitle = $title ?? 'Client — Taxi-Brousse';
$action = ($mode ?? 'create') === 'create'
    ? ($base_url ?? '/') . 'clients'
    : ($base_url ?? '/') . 'clients/' . (int) ($customer['id'] ?? 0);
include __DIR__ . '/../header.php';
?>
<section class="card">
    <p class="meta"><a href="<?= $e($baseUrl) ?>clients"><?= $e($tr('clients.back', '← Retour aux clients')) ?></a></p>
    <h1><?= $e((isset($mode) && $mode === 'edit') ? $tr('common.edit', 'Modifier') : $tr('users.new', 'Nouvel utilisateur')) ?></h1>
    <?php if (isset($errors['global'])): ?>
        <div class="notice error"><?= $e($errors['global']) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= $e($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
        <div class="field">
            <label for="full_name"><?= $e($tr('profile.name', 'Nom complet')) ?> *</label>
            <input id="full_name" name="full_name" maxlength="150" value="<?= isset($customer['full_name']) ? $e($customer['full_name']) : '' ?>" required>
            <?php if (isset($errors['full_name'])): ?><small><?= $e($errors['full_name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="phone"><?= $e($tr('clients.col_phone', 'Téléphone')) ?></label>
            <input id="phone" name="phone" type="tel" maxlength="32" value="<?= isset($customer['phone']) ? $e($customer['phone']) : '' ?>" autocomplete="tel">
            <?php if (isset($errors['phone'])): ?><small><?= $e($errors['phone']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="cin_or_id"><?= $e($tr('clients.col_cin', 'CIN / Identifiant')) ?></label>
            <input id="cin_or_id" name="cin_or_id" maxlength="64" value="<?= isset($customer['cin_or_id']) ? $e($customer['cin_or_id']) : '' ?>">
            <?php if (isset($errors['cin_or_id'])): ?><small><?= $e($errors['cin_or_id']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="address"><?= $e($tr('clients.address', 'Adresse')) ?></label>
            <textarea id="address" name="address" maxlength="255"><?= isset($customer['address']) ? $e($customer['address']) : '' ?></textarea>
            <?php if (isset($errors['address'])): ?><small><?= $e($errors['address']) ?></small><?php endif; ?>
        </div>
        <div class="actions">
            <button type="submit"><?= (isset($mode) && $mode === 'edit') ? $e($tr('common.save_changes', 'Enregistrer les modifications')) : $e($tr('clients.create_btn', 'Créer le client')) ?></button>
            <a class="button secondary" href="<?= $e($baseUrl) ?>clients"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
