<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $trajet */
/** @var array<int, array<string, mixed>> $tarifs */
$pageTitle = ($trajet['name'] ?? 'Trajet') . ' — Trajets';
include __DIR__ . '/../header.php';
$isManager = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);
?>
<?php if (!empty($flash)): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
<?php endif; ?>
<section class="card">
    <nav class="breadcrumb" aria-label="Fil d'Ariane">
        <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
        <a href="<?= $e($baseUrl) ?>trajets">Trajets</a> ›
        <span><?= $e($trajet['name']) ?></span>
    </nav>
    <div class="toolbar">
        <div><h1><?= $e($trajet['name']) ?></h1><p class="meta"><?= $e($trajet['code'] ?? 'Sans code') ?> · <?= $e($trajet['category_name'] ?? 'Sans catégorie') ?></p></div>
        <?php if ((int) $trajet['is_active'] === 1): ?><span class="badge success">Actif</span><?php else: ?><span class="badge">Inactif</span><?php endif; ?>
    </div>
    <dl>
        <dt>Départ</dt><dd><?= $e($trajet['departure_city']) ?></dd>
        <dt>Arrivée</dt><dd><?= $e($trajet['arrival_city']) ?></dd>
        <dt>Date et heure</dt><dd><?= $e($trajet['departure_at'] ?? 'Non définie') ?></dd>
        <dt>Véhicule</dt><dd><?= $e($trajet['vehicle_plate'] ?? 'Non renseigné') ?></dd>
        <dt>Places disponibles</dt><dd><?= (int) $trajet['available_seats'] ?></dd>
        <dt>Créé le</dt><dd><?= $e($trajet['created_at'] ?? '—') ?></dd>
    </dl>
</section>
<section class="card">
    <h2>Tarifs selon la catégorie</h2>
    <?php if ($tarifs === []): ?>
        <p class="empty">Les tarifs par catégorie ne sont pas encore définis pour ce trajet.</p>
    <?php else: ?>
        <dl>
            <?php foreach ($tarifs as $tarif): ?>
                <dt><?= $e($tarif['status_voiture_nom']) ?></dt>
                <dd><?= number_format((float) $tarif['prix'], 0, ',', ' ') ?> Ar</dd>
            <?php endforeach; ?>
        </dl>
    <?php endif; ?>
    <div class="actions">
        <?php if ($isManager): ?>
            <a class="button" href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>/edit">Modifier</a>
            <a class="button danger" href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>/delete">Supprimer</a>
        <?php endif; ?>
        <?php if ((int) $trajet['is_active'] === 1 && (int) $trajet['available_seats'] > 0): ?>
            <a class="button" href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $trajet['id'] ?>">Réserver ce trajet</a>
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
