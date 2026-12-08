<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $customer */
$pageTitle = 'Confirmer la suppression — Clients';
include __DIR__ . '/../header.php';
?>
<section class="card">
    <h1>Confirmer la suppression</h1>
    <p>Voulez-vous vraiment supprimer le client <strong><?= $e($customer['full_name']) ?></strong> ?</p>
    <p class="muted">La suppression est logique : les réservations existantes seront conservées.</p>
    <form method="post" action="<?= $e($base_url ?? '/') ?>clients/<?= (int) $customer['id'] ?>/delete">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <div class="actions">
            <button class="danger" type="submit">Confirmer la suppression</button>
            <a class="button secondary" href="<?= $e($base_url ?? '/') ?>clients/<?= (int) $customer['id'] ?>">Annuler</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
