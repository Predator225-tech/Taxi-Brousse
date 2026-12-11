<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $voiture */
include __DIR__ . '/../../header.php';
?>
<section class="card form-shell">
    <h1>Supprimer la voiture</h1>
    <p>Confirmer la suppression de <strong><?= $e($voiture['marque']) ?> <?= $e($voiture['modele']) ?></strong> (<?= $e($voiture['numero_immatriculation']) ?>) ?</p>
    <p class="notice">Les créneaux de disponibilité associés seront également supprimés.</p>
    <form method="post" action="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/delete">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <div class="actions">
            <button class="danger" type="submit">Confirmer la suppression</button>
            <a class="button secondary" href="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>">Annuler</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
