<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $trajet */
$pageTitle = 'Confirmer la suppression — Trajets';
include __DIR__ . '/../header.php';
?>
<section class="card">
    <h1>Confirmer la suppression</h1>
    <p>Voulez-vous vraiment supprimer le trajet <strong><?= $e($trajet['name']) ?></strong> ?</p>
    <?php if (!empty($hasOrderLines)): ?>
        <p class="notice">Ce trajet est associé à des réservations. Il sera archivé plutôt que supprimé définitivement.</p>
    <?php else: ?>
        <p class="notice error">Ce trajet sera supprimé définitivement.</p>
    <?php endif; ?>
    <form method="post" action="<?= $e($base_url ?? '/') ?>trajets/<?= (int) $trajet['id'] ?>/delete">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <div class="actions">
            <button class="danger" type="submit">Confirmer</button>
            <a class="button secondary" href="<?= $e($base_url ?? '/') ?>trajets/<?= (int) $trajet['id'] ?>">Annuler</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
