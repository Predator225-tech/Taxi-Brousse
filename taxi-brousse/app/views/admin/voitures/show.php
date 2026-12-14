<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $voiture */
/** @var array<int, array<string, mixed>> $disponibilites */
$availabilityValues = is_array($availabilityValues ?? null) ? $availabilityValues : [];
$availabilityErrors = is_array($availabilityErrors ?? null) ? $availabilityErrors : [];
$newAvailabilityValues = is_array($newAvailabilityValues ?? null) ? $newAvailabilityValues : [];
$newAvailabilityErrors = is_array($newAvailabilityErrors ?? null) ? $newAvailabilityErrors : [];
include __DIR__ . '/../../header.php';
?>
<div class="toolbar">
    <div>
        <p class="meta"><a href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('cars.back', '← Retour aux voitures')) ?></a></p>
        <h1><?= $e($voiture['numero_immatriculation']) ?></h1>
    </div>
    <div class="actions">
        <a class="button secondary" href="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/edit"><?= $e($tr('common.edit', 'Modifier')) ?></a>
        <a class="button danger" href="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/delete"><?= $e($tr('common.delete', 'Supprimer')) ?></a>
    </div>
</div>
<?php if (!empty($flash)): ?>
    <div class="notice <?= (isset($flash['type']) && $flash['type'] === 'error') ? 'error' : 'success' ?>"><?= isset($flash['message']) ? $e($flash['message']) : '' ?></div>
<?php endif; ?>
<section class="card">
    <h2><?= $e($tr('cars.info_title', 'Informations')) ?></h2>
    <dl>
        <dt><?= $e($tr('cars.brand_model', 'Marque et modèle')) ?></dt><dd><?= $e($voiture['marque']) ?> <?= $e($voiture['modele']) ?></dd>
        <dt><?= $e($tr('cars.seats_count', 'Nombre de places')) ?></dt><dd><?= (int) $voiture['places'] ?></dd>
        <dt><?= $e($tr('bookings.col_category', 'Catégorie')) ?></dt><dd><?= $e($trVal($voiture['statut_nom'])) ?></dd>
        <dt><?= $e($tr('cars.cat_price', 'Tarif de la catégorie')) ?></dt><dd><?= number_format((float) $voiture['statut_prix'], 0, ',', ' ') ?> Ar</dd>
    </dl>
</section>
<section class="card">
    <h2><?= $e($tr('cars.slots_title', 'Disponibilités par date et heure')) ?></h2>
    <?php if ($disponibilites === []): ?>
        <p class="empty"><?= $e($tr('cars.slots_empty', 'Aucun créneau défini pour cette voiture.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th><?= $e($tr('cars.col_slot', 'Créneau')) ?></th><th><?= $e($tr('common.actions', 'Actions')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($disponibilites as $disponibilite): ?>
                    <tr>
                        <td>
                            <?php
                            $availabilityId = (int) $disponibilite['id'];
                            $formValues = isset($availabilityValues[$availabilityId]) ? $availabilityValues[$availabilityId] : $disponibilite;
                            $formErrors = isset($availabilityErrors[$availabilityId]) ? $availabilityErrors[$availabilityId] : [];
                            ?>
                            <form method="post" action="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/disponibilites/<?= (int) $disponibilite['id'] ?>">
                                <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
                                <label class="sr-only" for="date-<?= $availabilityId ?>"><?= $e($tr('bookings.col_datetime', 'Date et heure')) ?></label>
                                <input id="date-<?= $availabilityId ?>" name="date_heure" type="datetime-local" value="<?= $e(substr(str_replace(' ', 'T', (string) $formValues['date_heure']), 0, 16)) ?>" required>
                                <?php if (isset($formErrors['date_heure'])): ?><small><?= $e($formErrors['date_heure']) ?></small><?php endif; ?>
                                <label class="sr-only" for="disponible-<?= $availabilityId ?>"><?= $e($tr('cars.state', 'État')) ?></label>
                                <select id="disponible-<?= $availabilityId ?>" name="disponible" required>
                                    <option value="1" <?= (int) $formValues['disponible'] === 1 ? 'selected' : '' ?>><?= $e($tr('slots.available', 'Disponible')) ?></option>
                                    <option value="0" <?= (int) $formValues['disponible'] === 0 ? 'selected' : '' ?>><?= $e($tr('slots.unavailable', 'Indisponible')) ?></option>
                                </select>
                                <?php if (isset($formErrors['disponible'])): ?><small><?= $e($formErrors['disponible']) ?></small><?php endif; ?>
                                <button type="submit"><?= $e($tr('common.save', 'Enregistrer')) ?></button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/disponibilites/<?= (int) $disponibilite['id'] ?>/delete">
                                <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
                                <button class="danger" type="submit"><?= $e($tr('common.delete', 'Supprimer')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<section class="card">
    <h2><?= $e($tr('cars.add_slot_title', 'Ajouter un créneau')) ?></h2>
    <form method="post" action="<?= $e($baseUrl) ?>admin/voitures/<?= (int) $voiture['id'] ?>/disponibilites">
        <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
        <div class="form-grid">
            <div class="field">
                <label for="new-date"><?= $e($tr('bookings.col_datetime', 'Date et heure')) ?> *</label>
                <input id="new-date" name="date_heure" type="datetime-local" value="<?= isset($newAvailabilityValues['date_heure']) ? $e($newAvailabilityValues['date_heure']) : '' ?>" required>
                <?php if (isset($newAvailabilityErrors['date_heure'])): ?><small><?= $e($newAvailabilityErrors['date_heure']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="new-disponible"><?= $e($tr('cars.state', 'État')) ?> *</label>
                <select id="new-disponible" name="disponible" required>
                    <option value="1" <?= (isset($newAvailabilityValues['disponible']) ? (string) $newAvailabilityValues['disponible'] : '1') === '1' ? 'selected' : '' ?>><?= $e($tr('slots.available', 'Disponible')) ?></option>
                    <option value="0" <?= (isset($newAvailabilityValues['disponible']) ? (string) $newAvailabilityValues['disponible'] : '1') === '0' ? 'selected' : '' ?>><?= $e($tr('slots.unavailable', 'Indisponible')) ?></option>
                </select>
                <?php if (isset($newAvailabilityErrors['disponible'])): ?><small><?= $e($newAvailabilityErrors['disponible']) ?></small><?php endif; ?>
            </div>
        </div>
        <button type="submit"><?= $e($tr('cars.add_slot_btn', 'Ajouter le créneau')) ?></button>
    </form>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
