<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $trajet */
$pageTitle = 'Confirmer la suppression — Trajets';
include __DIR__ . '/../header.php';
?>
<section class="card">
    <h1><?= $e($tr('trips.delete_title', 'Confirmer la suppression')) ?></h1>
    <p><?= $e($tr('trips.delete_confirm', 'Voulez-vous vraiment supprimer le trajet')) ?> <strong><?= $e($trajet['name']) ?></strong> ?</p>
    <?php if (!empty($hasOrderLines)): ?>
        <p class="notice"><?= $e($tr('trips.delete_archive', 'Ce trajet est associé à des réservations. Il sera archivé plutôt que supprimé définitivement.')) ?></p>
    <?php else: ?>
        <p class="notice error"><?= $e($tr('trips.delete_permanent', 'Ce trajet sera supprimé définitivement.')) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>/delete">
        <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
        <div class="actions">
            <button class="danger" type="submit"><?= $e($tr('common.confirm', 'Confirmer')) ?></button>
            <a class="button secondary" href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
