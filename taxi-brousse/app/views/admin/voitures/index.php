<?php
/** @var \Closure(mixed): string $e */
/** @var array<int, array<string, mixed>> $voitures */
include __DIR__ . '/../../header.php';
?>
<div class="toolbar">
    <div>
        <h1><?= $e($tr('cars.title', 'Gestion des voitures')) ?></h1>
        <p class="muted"><?= count($voitures) ?> <?= $e($tr('cars.count', 'voiture(s)')) ?></p>
    </div>
    <div class="actions">
        <a class="button secondary" href="<?= $e($baseUrl) ?>admin/statuts"><?= $e($tr('cars.categories_btn', 'Catégories et tarifs')) ?></a>
        <a class="button" href="<?= $e($baseUrl) ?>admin/voitures/create"><?= $e($tr('cars.add_btn', 'Ajouter une voiture')) ?></a>
    </div>
</div>
<?php if (!empty($flash)): ?>
    <div class="notice <?= (isset($flash['type']) && $flash['type'] === 'error') ? 'error' : 'success' ?>"><?= isset($flash['message']) ? $e($flash['message']) : '' ?></div>
<?php endif; ?>
<section class="card">
    <?php if ($voitures === []): ?>
        <p class="empty"><?= $e($tr('cars.empty', 'Aucune voiture enregistrée. Ajoutez-en une pour commencer.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th><?= $e($tr('bookings.col_plate', 'Immatriculation')) ?></th>
                    <th><?= $e($tr('bookings.col_vehicle', 'Voiture')) ?></th>
                    <th><?= $e($tr('bookings.col_category', 'Catégorie')) ?></th>
                    <th><?= $e($tr('bookings.col_seats', 'Places')) ?></th>
                    <th><?= $e($tr('cars.col_slots', 'Créneaux disponibles')) ?></th>
                    <th><?= $e($tr('common.actions', 'Actions')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($voitures as $voiture): ?>
                    <tr>
                        <td><a href="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>"><strong><?= $e($voiture['numero_immatriculation']) ?></strong></a></td>
                        <td><?= $e($voiture['marque']) ?> <?= $e($voiture['modele']) ?></td>
                        <td><?= $e($trVal($voiture['statut_nom'])) ?> · <?= number_format((float) $voiture['statut_prix'], 0, ',', ' ') ?> Ar</td>
                        <td><?= (int) $voiture['places'] ?></td>
                        <td><?= (int) $voiture['creneaux_disponibles'] ?> / <?= (int) $voiture['total_creneaux'] ?></td>
                        <td class="actions">
                            <a class="button secondary" href="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/edit"><?= $e($tr('common.edit', 'Modifier')) ?></a>
                            <a class="button danger" href="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/delete"><?= $e($tr('common.delete', 'Supprimer')) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
