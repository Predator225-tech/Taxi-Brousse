<?php
/** @var \Closure(mixed): string $e */
/** @var array<int, array<string, mixed>> $voitures */
include __DIR__ . '/../../header.php';
?>
<div class="toolbar">
    <div>
        <h1>Gestion des voitures</h1>
        <p class="muted"><?= count($voitures) ?> voiture(s)</p>
    </div>
    <div class="actions">
        <a class="button secondary" href="<?= $e($base_url ?? '/') ?>admin/statuts">Catégories et tarifs</a>
        <a class="button" href="<?= $e($base_url ?? '/') ?>admin/voitures/create">Ajouter une voiture</a>
    </div>
</div>
<?php if (!empty($flash)): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
<?php endif; ?>
<section class="card">
    <?php if ($voitures === []): ?>
        <p class="empty">Aucune voiture enregistrée. Ajoutez-en une pour commencer.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Immatriculation</th><th>Voiture</th><th>Catégorie</th><th>Places</th><th>Créneaux disponibles</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($voitures as $voiture): ?>
                    <tr>
                        <td><a href="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>"><strong><?= $e($voiture['numero_immatriculation']) ?></strong></a></td>
                        <td><?= $e($voiture['marque']) ?> <?= $e($voiture['modele']) ?></td>
                        <td><?= $e($voiture['statut_nom']) ?> · <?= number_format((float) $voiture['statut_prix'], 0, ',', ' ') ?> Ar</td>
                        <td><?= (int) $voiture['places'] ?></td>
                        <td><?= (int) $voiture['creneaux_disponibles'] ?> / <?= (int) $voiture['total_creneaux'] ?></td>
                        <td class="actions">
                            <a class="button secondary" href="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/edit">Modifier</a>
                            <a class="button danger" href="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/delete">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
