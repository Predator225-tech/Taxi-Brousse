<?php
/** @var \Closure(mixed): string $e */
$pageTitle = $title ?? 'Client — Taxi-Brousse';
$action = ($mode ?? 'create') === 'create'
    ? ($base_url ?? '/') . 'clients'
    : ($base_url ?? '/') . 'clients/' . (int) ($customer['id'] ?? 0);
include __DIR__ . '/../header.php';
?>
<section class="card">
    <p class="meta"><a href="<?= $e($base_url ?? '/') ?>clients">← Retour aux clients</a></p>
    <h1><?= $e($title ?? 'Client') ?></h1>
    <?php if (isset($errors['global'])): ?>
        <div class="notice error"><?= $e($errors['global']) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= $e($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <div class="field">
            <label for="full_name">Nom complet *</label>
            <input id="full_name" name="full_name" maxlength="150" value="<?= $e($customer['full_name'] ?? '') ?>" required>
            <?php if (isset($errors['full_name'])): ?><small><?= $e($errors['full_name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="phone">Téléphone</label>
            <input id="phone" name="phone" type="tel" maxlength="32" value="<?= $e($customer['phone'] ?? '') ?>" autocomplete="tel">
            <?php if (isset($errors['phone'])): ?><small><?= $e($errors['phone']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="cin_or_id">CIN / Identifiant</label>
            <input id="cin_or_id" name="cin_or_id" maxlength="64" value="<?= $e($customer['cin_or_id'] ?? '') ?>">
            <?php if (isset($errors['cin_or_id'])): ?><small><?= $e($errors['cin_or_id']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="address">Adresse</label>
            <textarea id="address" name="address" maxlength="255"><?= $e($customer['address'] ?? '') ?></textarea>
            <?php if (isset($errors['address'])): ?><small><?= $e($errors['address']) ?></small><?php endif; ?>
        </div>
        <div class="actions">
            <button type="submit"><?= ($mode ?? 'create') === 'create' ? 'Créer le client' : 'Enregistrer les modifications' ?></button>
            <a class="button secondary" href="<?= $e($base_url ?? '/') ?>clients">Annuler</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
