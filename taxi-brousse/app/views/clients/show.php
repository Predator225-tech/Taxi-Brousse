<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $customer */
$pageTitle = ($customer['full_name'] ?? 'Client') . ' — Clients';
include __DIR__ . '/../header.php';
?>
<?php if (!empty($flash)): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
<?php endif; ?>
<section class="card">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
        <a href="<?= $e($baseUrl) ?>clients"><?= $e($tr('users.title', 'Utilisateurs')) ?></a> ›
        <span><?= $e($customer['full_name']) ?></span>
    </nav>
    <div class="toolbar">
        <h1><?= $e($customer['full_name']) ?></h1>
        <?php if ((int) $customer['is_deleted'] === 1): ?>
            <span class="badge danger"><?= $e($tr('common.deleted', 'Supprimé')) ?></span>
        <?php else: ?>
            <span class="badge success"><?= $e($tr('common.active', 'Actif')) ?></span>
        <?php endif; ?>
    </div>
    <dl>
        <dt><?= $e($tr('clients.col_phone', 'Téléphone')) ?></dt><dd><?= isset($customer['phone']) && $customer['phone'] !== '' ? $e($customer['phone']) : $e($tr('common.not_provided', 'Non renseigné')) ?></dd>
        <dt><?= $e($tr('clients.col_cin', 'CIN / Identifiant')) ?></dt><dd><?= isset($customer['cin_or_id']) && $customer['cin_or_id'] !== '' ? $e($customer['cin_or_id']) : $e($tr('common.not_provided', 'Non renseigné')) ?></dd>
        <dt><?= $e($tr('clients.address', 'Adresse')) ?></dt><dd><?= isset($customer['address']) && $customer['address'] !== '' ? $e($customer['address']) : $e($tr('common.not_provided_f', 'Non renseignée')) ?></dd>
        <dt><?= $e($tr('common.created_at', 'Créé le')) ?></dt><dd><?= isset($customer['created_at']) && $customer['created_at'] !== '' ? $e($customer['created_at']) : '—' ?></dd>
    </dl>
    <?php if ((int) $customer['is_deleted'] !== 1): ?>
        <div class="actions">
            <a class="button" href="<?= $e($baseUrl) ?>clients/<?= (int) $customer['id'] ?>/edit"><?= $e($tr('common.edit', 'Modifier')) ?></a>
            <a class="button danger" href="<?= $e($baseUrl) ?>clients/<?= (int) $customer['id'] ?>/delete"><?= $e($tr('common.delete', 'Supprimer')) ?></a>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
