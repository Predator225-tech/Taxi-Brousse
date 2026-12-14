<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $voiture */
include __DIR__ . '/../../header.php';
?>
<section class="card form-shell">
    <h1><?= $e($tr('cars.delete_title', 'Supprimer la voiture')) ?></h1>
    <p><?= $e($tr('cars.delete_confirm', 'Confirmer la suppression de')) ?> <strong><?= $e($voiture['marque']) ?> <?= $e($voiture['modele']) ?></strong> (<?= $e($voiture['numero_immatriculation']) ?>) ?</p>
    <p class="notice"><?= $e($tr('cars.delete_slots_note', 'Les créneaux de disponibilité associés seront également supprimés.')) ?></p>
    <form method="post" action="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/delete">
        <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
        <div class="actions">
            <button class="danger" type="submit"><?= $e($tr('common.confirm_delete', 'Confirmer la suppression')) ?></button>
            <a class="button secondary" href="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
