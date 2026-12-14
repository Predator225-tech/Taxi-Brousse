<?php
$pageTitle = 'Créneaux & Disponibilités des voitures — Taxi-Brousse';
include __DIR__ . '/../header.php';
$isAdmin = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && $authUser['role'] === 'administrateur';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
    <span><?= $e($tr('slots.crumb', 'Créneaux des voitures')) ?></span>
</nav>

<div class="toolbar">
    <div>
        <h1><?= $e($tr('slots.title', 'Créneaux & disponibilités des voitures')) ?></h1>
        <p class="muted"><?= $e($tr('slots.sub', 'Le gestionnaire remet la voiture disponible après le voyage ; l’administrateur valide ou bloque les créneaux.')) ?></p>
    </div>
    <?php if ($isAdmin): ?>
        <a class="button" href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('slots.manage_cars', 'Gérer les voitures (Admin)')) ?></a>
    <?php endif; ?>
</div>

<section class="card">
    <?php if (empty($slots)): ?>
        <p class="empty"><?= $e($tr('slots.empty', 'Aucun créneau de voiture enregistré.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= $e($tr('bookings.col_datetime', 'Date et heure')) ?></th>
                        <th><?= $e($tr('bookings.col_vehicle', 'Voiture')) ?></th>
                        <th><?= $e($tr('bookings.col_plate', 'Immatriculation')) ?></th>
                        <th><?= $e($tr('bookings.col_category', 'Catégorie')) ?></th>
                        <th><?= $e($tr('common.status', 'Statut')) ?></th>
                        <th><?= $e($tr('common.actions', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($slots as $slot): ?>
                    <tr>
                        <td><strong><?= $e($slot['date_heure']) ?></strong></td>
                        <td><?= $e($slot['marque']) ?> <?= $e($slot['modele']) ?> (<?= (int) $slot['places'] ?> <?= $e($tr('bookings.seats_plural', 'places')) ?>)</td>
                        <td><span class="badge"><?= $e($slot['numero_immatriculation']) ?></span></td>
                        <td><?= $e($trVal($slot['statut_nom'])) ?></td>
                        <td>
                            <?php if ((int) $slot['disponible'] === 1): ?>
                                <span class="badge success"><?= $e($tr('slots.available', 'Disponible')) ?></span>
                            <?php else: ?>
                                <span class="badge danger"><?= $e($tr('slots.unavailable_trip', 'Indisponible / En voyage')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <?php if ((int) $slot['disponible'] === 0): ?>
                                <form method="post" action="<?= $e($baseUrl) ?>disponibilites/<?= (int) $slot['id'] ?>/remettre-disponible">
                                    <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                                    <button type="submit" class="button"><?= $e($tr('slots.release', 'Remettre disponible')) ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if ($isAdmin): ?>
                                <form method="post" action="<?= $e($baseUrl) ?>admin/disponibilites/<?= (int) $slot['id'] ?>/toggle">
                                    <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                                    <button type="submit" class="button secondary">
                                        <?= (int) $slot['disponible'] === 1 ? $e($tr('slots.block', 'Bloquer le créneau')) : $e($tr('slots.validate', 'Valider le créneau')) ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>

