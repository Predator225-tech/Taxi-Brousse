<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $customer */
$pageTitle = 'Confirmer la suppression — Clients';
include __DIR__ . '/../header.php';
?>
<section class="card">
    <h1><?= $e($tr('common.confirm_delete', 'Confirmer la suppression')) ?></h1>
    <p><?= $e($tr('clients.delete_confirm', 'Voulez-vous vraiment supprimer le client')) ?> <strong><?= $e($customer['full_name']) ?></strong> ?</p>
    <p class="muted"><?= $e($tr('clients.delete_soft_note', 'La suppression est logique : les réservations existantes seront conservées.')) ?></p>
    <form method="post" action="<?= $e($baseUrl) ?>clients/<?= (int) $customer['id'] ?>/delete">
        <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
        <div class="actions">
            <button class="danger" type="submit"><?= $e($tr('common.confirm_delete', 'Confirmer la suppression')) ?></button>
            <a class="button secondary" href="<?= $e($baseUrl) ?>clients/<?= (int) $customer['id'] ?>"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
