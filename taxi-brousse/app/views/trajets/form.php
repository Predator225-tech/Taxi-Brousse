<?php
/** @var \Closure(mixed): string $e */
/** @var array<int, array<string, mixed>> $categories */
/** @var array<int, array<string, mixed>> $statutsVoiture */
/** @var array<string, mixed> $trajet */
$pageTitle = $title ?? 'Trajet — Taxi-Brousse';
$action = ($mode ?? 'create') === 'create'
    ? ($base_url ?? '/') . 'trajets'
    : ($base_url ?? '/') . 'trajets/' . (int) ($trajet['id'] ?? 0);
$departureValue = str_replace(' ', 'T', (string) ($trajet['departure_at'] ?? ''));
include __DIR__ . '/../header.php';
?>
<section class="card">
    <p class="meta"><a href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('trips.back', '← Retour aux trajets')) ?></a></p>
    <h1><?= $e((isset($mode) && $mode === 'edit') ? $tr('common.edit', 'Modifier') . ' — ' . $tr('trips.col_trip', 'Trajet') : $tr('trips.new', 'Nouveau trajet')) ?></h1>
    <?php if (isset($errors['global'])): ?><div class="notice error"><?= $e($errors['global']) ?></div><?php endif; ?>
    <form method="post" action="<?= $e($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
        <div class="field">
            <label for="category_id"><?= $e($tr('trips.category', 'Catégorie')) ?> *</label>
            <select id="category_id" name="category_id" required>
                <option value=""><?= $e($tr('common.choose_category', 'Choisir une catégorie')) ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (isset($trajet['category_id']) && (string) $trajet['category_id'] === (string) $category['id']) ? 'selected' : '' ?>><?= $e($trVal($category['name'])) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?><small><?= $e($errors['category_id']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="code"><?= $e($tr('trips.code', 'Code')) ?></label>
            <input id="code" name="code" maxlength="32" value="<?= isset($trajet['code']) ? $e($trajet['code']) : '' ?>">
            <?php if (isset($errors['code'])): ?><small><?= $e($errors['code']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="name"><?= $e($tr('trips.label', 'Libellé')) ?> *</label>
            <input id="name" name="name" maxlength="150" value="<?= isset($trajet['name']) ? $e($trajet['name']) : '' ?>" required>
            <?php if (isset($errors['name'])): ?><small><?= $e($errors['name']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="departure_city"><?= $e($tr('trips.departure_city', 'Ville de départ')) ?> *</label>
            <input id="departure_city" name="departure_city" maxlength="100" value="<?= isset($trajet['departure_city']) ? $e($trajet['departure_city']) : '' ?>" required>
            <?php if (isset($errors['departure_city'])): ?><small><?= $e($errors['departure_city']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="arrival_city"><?= $e($tr('trips.arrival_city', 'Ville d’arrivée')) ?> *</label>
            <input id="arrival_city" name="arrival_city" maxlength="100" value="<?= isset($trajet['arrival_city']) ? $e($trajet['arrival_city']) : '' ?>" required>
            <?php if (isset($errors['arrival_city'])): ?><small><?= $e($errors['arrival_city']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="departure_at"><?= $e($tr('trips.departure_at', 'Date et heure de départ')) ?></label>
            <input id="departure_at" name="departure_at" type="datetime-local" value="<?= $e(substr($departureValue, 0, 16)) ?>">
            <?php if (isset($errors['departure_at'])): ?><small><?= $e($errors['departure_at']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="vehicle_plate"><?= $e($tr('trips.vehicle_plate', 'Immatriculation')) ?></label>
            <input id="vehicle_plate" name="vehicle_plate" maxlength="32" value="<?= isset($trajet['vehicle_plate']) ? $e($trajet['vehicle_plate']) : '' ?>">
            <?php if (isset($errors['vehicle_plate'])): ?><small><?= $e($errors['vehicle_plate']) ?></small><?php endif; ?>
        </div>
        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('trips.tariffs_section', 'Tarifs par catégorie de voiture')) ?></p>
            <p class="muted"><?= $e($tr('trips.tariffs_hint', 'Définissez un prix en ariary pour chacune des catégories. Le tarif Standard reste enregistré comme prix de base du trajet.')) ?></p>
            <?php foreach ($statutsVoiture as $statut): ?>
                <?php
                $statusId = (int) $statut['id'];
                $tariffs = (isset($trajet['tarifs']) && is_array($trajet['tarifs'])) ? $trajet['tarifs'] : [];
                $tariffValue = isset($tariffs[$statusId]) ? $tariffs[$statusId] : '';
                ?>
                <div class="field">
                    <label for="tarif-<?= $statusId ?>"><?= $e($trVal($statut['nom'])) ?> (Ar) *</label>
                    <input id="tarif-<?= $statusId ?>" name="tarifs[<?= $statusId ?>]" type="number" min="1" step="1" value="<?= $e($tariffValue) ?>" required>
                    <?php if (isset($errors['tarifs_' . $statusId])): ?><small><?= $e($errors['tarifs_' . $statusId]) ?></small><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (isset($errors['tarifs'])): ?><small><?= $e($errors['tarifs']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label for="available_seats"><?= $e($tr('trips.available_seats', 'Places disponibles')) ?> *</label>
            <input id="available_seats" name="available_seats" type="number" min="0" step="1" value="<?= isset($trajet['available_seats']) ? (int) $trajet['available_seats'] : 0 ?>" required>
            <?php if (isset($errors['available_seats'])): ?><small><?= $e($errors['available_seats']) ?></small><?php endif; ?>
        </div>
        <div class="field">
            <label><input type="checkbox" name="is_active" value="1" <?= !empty($trajet['is_active']) ? 'checked' : '' ?>> <?= $e($tr('trips.is_active', 'Trajet actif')) ?></label>
        </div>
        <div class="actions">
            <button type="submit"><?= (isset($mode) && $mode === 'edit') ? $e($tr('common.save_changes', 'Enregistrer les modifications')) : $e($tr('trips.create_btn', 'Créer le trajet')) ?></button>
            <a class="button secondary" href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../footer.php'; ?>
