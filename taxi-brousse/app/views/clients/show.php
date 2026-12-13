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
    <nav class="breadcrumb" aria-label="Fil d'Ariane">
        <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
        <a href="<?= $e($baseUrl) ?>clients">Clients</a> ›
        <span><?= $e($customer['full_name']) ?></span>
    </nav>
    <div class="toolbar">
        <h1><?= $e($customer['full_name']) ?></h1>
        <?php if ((int) $customer['is_deleted'] === 1): ?>
            <span class="badge danger">Supprimé</span>
        <?php else: ?>
            <span class="badge success">Actif</span>
        <?php endif; ?>
    </div>
    <dl>
        <dt>Téléphone</dt><dd><?= $e($customer['phone'] ?? 'Non renseigné') ?></dd>
        <dt>CIN / Identifiant</dt><dd><?= $e($customer['cin_or_id'] ?? 'Non renseigné') ?></dd>
        <dt>Adresse</dt><dd><?= $e($customer['address'] ?? 'Non renseignée') ?></dd>
        <dt>Créé le</dt><dd><?= $e($customer['created_at'] ?? '—') ?></dd>
    </dl>
    <?php if ((int) $customer['is_deleted'] !== 1): ?>
        <div class="actions">
            <a class="button" href="<?= $e($base_url ?? '/') ?>clients/<?= (int) $customer['id'] ?>/edit">Modifier</a>
            <a class="button danger" href="<?= $e($base_url ?? '/') ?>clients/<?= (int) $customer['id'] ?>/delete">Supprimer</a>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
