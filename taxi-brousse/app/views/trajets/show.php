<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $trajet */
/** @var array<int, array<string, mixed>> $tarifs */
$trajetName = isset($trajet['name']) ? (string) $trajet['name'] : 'Trajet';
$pageTitle = $trajetName . ' — Trajets';

$arrivalCityRaw = isset($trajet['arrival_city']) ? strtolower(trim((string) $trajet['arrival_city'])) : '';
$cityMap = [
    'antsirabe' => 'city-bg-antsirabe',
    'toamasina' => 'city-bg-toamasina',
    'mahajanga' => 'city-bg-mahajanga',
    'fianarantsoa' => 'city-bg-fianarantsoa',
    'antananarivo' => 'city-bg-antananarivo',
];
$backdropMap = [
    'antsirabe' => 'backdrop-city-antsirabe',
    'toamasina' => 'backdrop-city-toamasina',
    'mahajanga' => 'backdrop-city-mahajanga',
    'fianarantsoa' => 'backdrop-city-fianarantsoa',
    'antananarivo' => 'backdrop-city-antananarivo',
];
$cityBgClass = isset($cityMap[$arrivalCityRaw]) ? $cityMap[$arrivalCityRaw] : 'city-bg-default';
$pageBackdropClass = isset($backdropMap[$arrivalCityRaw]) ? $backdropMap[$arrivalCityRaw] : 'backdrop-fleet-classe';

include __DIR__ . '/../header.php';
$isManager = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);
?>
<div class="detail-shell">
    <?php if (!empty($flash)): ?>
        <div class="notice <?= (isset($flash['type']) && $flash['type'] === 'error') ? 'error' : 'success' ?>"><?= isset($flash['message']) ? $e($flash['message']) : '' ?></div>
    <?php endif; ?>

    <section class="photo-banner immersive-head <?= $e($cityBgClass) ?>">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
            <a href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('nav.trips', 'Trajets')) ?></a> ›
            <span><?= $e($trajetName) ?></span>
        </nav>
        <?php if (!empty($trajet['arrival_city'])): ?>
            <span class="city-eyebrow"><?= $e($tr('trips.destination', 'Destination')) ?> · <?= $e($trajet['arrival_city']) ?></span>
        <?php endif; ?>
        <div class="toolbar">
            <div>
                <h1><?= $e($trajetName) ?></h1>
                <p class="meta">
                    <?= $e($trajet['departure_city']) ?> → <?= $e($trajet['arrival_city']) ?>
                    · <?= isset($trajet['code']) && $trajet['code'] !== '' ? $e($trajet['code']) : $e($tr('common.no_code', 'Sans code')) ?>
                    · <?= isset($trajet['category_name']) && $trajet['category_name'] !== '' ? $e($trVal($trajet['category_name'])) : $e($tr('common.no_category', 'Sans catégorie')) ?>
                </p>
            </div>
            <?php if ((int) $trajet['is_active'] === 1): ?>
                <span class="badge success"><?= $e($tr('common.active', 'Actif')) ?></span>
            <?php else: ?>
                <span class="badge"><?= $e($tr('common.inactive', 'Inactif')) ?></span>
            <?php endif; ?>
        </div>
    </section>

    <section class="card immersive-body">
        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('trips.info_title', 'Informations du trajet')) ?></p>
            <dl>
                <dt><?= $e($tr('trips.col_from', 'Départ')) ?></dt><dd><?= $e($trajet['departure_city']) ?></dd>
                <dt><?= $e($tr('trips.col_to', 'Arrivée')) ?></dt><dd><?= $e($trajet['arrival_city']) ?></dd>
                <dt><?= $e($tr('trips.date_time', 'Date et heure')) ?></dt><dd><?= isset($trajet['departure_at']) && $trajet['departure_at'] !== '' ? $e($trajet['departure_at']) : $e($tr('common.not_defined', 'Non définie')) ?></dd>
                <dt><?= $e($tr('trips.vehicle', 'Véhicule')) ?></dt><dd><?= isset($trajet['vehicle_plate']) && $trajet['vehicle_plate'] !== '' ? $e($trajet['vehicle_plate']) : $e($tr('common.not_provided', 'Non renseigné')) ?></dd>
                <dt><?= $e($tr('trips.available_seats', 'Places disponibles')) ?></dt><dd><?= (int) $trajet['available_seats'] ?></dd>
                <dt><?= $e($tr('common.created_at', 'Créé le')) ?></dt><dd><?= isset($trajet['created_at']) && $trajet['created_at'] !== '' ? $e($trajet['created_at']) : '—' ?></dd>
            </dl>
        </div>

        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('trips.tariffs_title', 'Tarifs selon la catégorie')) ?></p>
            <?php if ($tarifs === []): ?>
                <p class="empty"><?= $e($tr('trips.tariffs_empty', 'Les tarifs par catégorie ne sont pas encore définis pour ce trajet.')) ?></p>
            <?php else: ?>
                <dl>
                    <?php foreach ($tarifs as $tarif): ?>
                        <dt><?= $e($trVal($tarif['status_voiture_nom'])) ?></dt>
                        <dd><?= number_format((float) $tarif['prix'], 0, ',', ' ') ?> Ar</dd>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
        </div>

        <div class="actions">
            <?php if ((int) $trajet['is_active'] === 1 && (int) $trajet['available_seats'] > 0): ?>
                <a class="button" href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $trajet['id'] ?>"><?= $e($tr('trips.book_this', 'Réserver ce trajet')) ?></a>
            <?php endif; ?>
            <?php if ($isManager): ?>
                <a class="button secondary" href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>/edit"><?= $e($tr('common.edit', 'Modifier')) ?></a>
                <a class="button danger" href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>/delete"><?= $e($tr('common.delete', 'Supprimer')) ?></a>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
