<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $trajet */
$pageTitle = ($trajet['name'] ?? 'Trajet') . ' — Trajets';
include __DIR__ . '/../header.php';
?>
<?php if (!empty($flash)): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
<?php endif; ?>
<section class="card">
    <p class="meta"><a href="<?= $e($base_url ?? '/') ?>trajets">← Retour aux trajets</a></p>
    <div class="toolbar">
        <div><h1><?= $e($trajet['name']) ?></h1><p class="meta"><?= $e($trajet['code'] ?? 'Sans code') ?> · <?= $e($trajet['category_name'] ?? 'Sans catégorie') ?></p></div>
        <?php if ((int) $trajet['is_active'] === 1): ?><span class="badge success">Actif</span><?php else: ?><span class="badge">Inactif</span><?php endif; ?>
    </div>
    <dl>
        <dt>Départ</dt><dd><?= $e($trajet['departure_city']) ?></dd>
        <dt>Arrivée</dt><dd><?= $e($trajet['arrival_city']) ?></dd>
        <dt>Date et heure</dt><dd><?= $e($trajet['departure_at'] ?? 'Non définie') ?></dd>
        <dt>Véhicule</dt><dd><?= $e($trajet['vehicle_plate'] ?? 'Non renseigné') ?></dd>
        <dt>Tarif</dt><dd><?= number_format((float) $trajet['unit_price'], 0, ',', ' ') ?> Ar</dd>
        <dt>Places disponibles</dt><dd><?= (int) $trajet['available_seats'] ?></dd>
        <dt>Créé le</dt><dd><?= $e($trajet['created_at'] ?? '—') ?></dd>
    </dl>
    <div class="actions">
        <a class="button" href="<?= $e($base_url ?? '/') ?>trajets/<?= (int) $trajet['id'] ?>/edit">Modifier</a>
        <a class="button danger" href="<?= $e($base_url ?? '/') ?>trajets/<?= (int) $trajet['id'] ?>/delete">Supprimer</a>
    </div>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
