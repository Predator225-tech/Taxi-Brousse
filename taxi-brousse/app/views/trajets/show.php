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
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
            <a href="<?= $e($baseUrl) ?>trajets">Trajets</a> ›
            <span><?= $e($trajetName) ?></span>
        </nav>
        <?php if (!empty($trajet['arrival_city'])): ?>
            <span class="city-eyebrow">Destination · <?= $e($trajet['arrival_city']) ?></span>
        <?php endif; ?>
        <div class="toolbar">
            <div>
                <h1><?= $e($trajetName) ?></h1>
                <p class="meta">
                    <?= $e($trajet['departure_city']) ?> → <?= $e($trajet['arrival_city']) ?>
                    · <?= isset($trajet['code']) && $trajet['code'] !== '' ? $e($trajet['code']) : 'Sans code' ?>
                    · <?= isset($trajet['category_name']) && $trajet['category_name'] !== '' ? $e($trajet['category_name']) : 'Sans catégorie' ?>
                </p>
            </div>
            <?php if ((int) $trajet['is_active'] === 1): ?>
                <span class="badge success">Actif</span>
            <?php else: ?>
                <span class="badge">Inactif</span>
            <?php endif; ?>
        </div>
    </section>

    <section class="card immersive-body">
        <div class="form-section">
            <p class="form-section-title">Informations du trajet</p>
            <dl>
                <dt>Départ</dt><dd><?= $e($trajet['departure_city']) ?></dd>
                <dt>Arrivée</dt><dd><?= $e($trajet['arrival_city']) ?></dd>
                <dt>Date et heure</dt><dd><?= isset($trajet['departure_at']) && $trajet['departure_at'] !== '' ? $e($trajet['departure_at']) : 'Non définie' ?></dd>
                <dt>Véhicule</dt><dd><?= isset($trajet['vehicle_plate']) && $trajet['vehicle_plate'] !== '' ? $e($trajet['vehicle_plate']) : 'Non renseigné' ?></dd>
                <dt>Places disponibles</dt><dd><?= (int) $trajet['available_seats'] ?></dd>
                <dt>Créé le</dt><dd><?= isset($trajet['created_at']) && $trajet['created_at'] !== '' ? $e($trajet['created_at']) : '—' ?></dd>
            </dl>
        </div>

        <div class="form-section">
            <p class="form-section-title">Tarifs selon la catégorie</p>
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
        </div>

        <div class="actions">
            <?php if ((int) $trajet['is_active'] === 1 && (int) $trajet['available_seats'] > 0): ?>
                <a class="button" href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $trajet['id'] ?>">Réserver ce trajet</a>
            <?php endif; ?>
            <?php if ($isManager): ?>
                <a class="button secondary" href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>/edit">Modifier</a>
                <a class="button danger" href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>/delete">Supprimer</a>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
