<?php
$pageTitle = 'Réservations — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="toolbar">
    <div>
        <h1><?= $e($tr('bookings.title', 'Réservations')) ?></h1>
        <p class="muted"><?= count($reservations) ?> <?= $e($tr('bookings.count', 'réservation(s)')) ?></p>
    </div>
    <a class="button" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('bookings.new', 'Nouvelle réservation')) ?></a>
</div>

<section class="card">
    <?php if (empty($reservations)): ?>
        <p class="empty"><?= $e($tr('bookings.empty', 'Aucune réservation enregistrée pour le moment.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= $e($tr('bookings.col_ticket', 'Billet')) ?></th>
                        <th><?= $e($tr('bookings.col_client', 'Client')) ?></th>
                        <th><?= $e($tr('bookings.col_trip', 'Trajet')) ?></th>
                        <th><?= $e($tr('bookings.col_seats', 'Places')) ?></th>
                        <th><?= $e($tr('bookings.col_seat_num', 'Siège')) ?></th>
                        <th><?= $e($tr('bookings.col_total', 'Total')) ?></th>
                        <th><?= $e($tr('bookings.col_status', 'Statut')) ?></th>
                        <th><?= $e($tr('bookings.col_date', 'Date')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reservations as $res): ?>
                    <tr>
                        <td><a href="<?= $e($baseUrl) ?>reservations/<?= (int) $res['id'] ?>"><strong><?= $e($tr('bookings.view_ticket', 'Voir le billet')) ?></strong></a></td>
                        <td><?= $e($res['customer_name']) ?></td>
                        <td>
                            <?php if (isset($res['trajet_name'])): ?>
                                <strong><?= $e($res['trajet_name']) ?></strong>
                                <?php if (!empty($res['status_voiture_nom'])): ?>
                                    <br><span class="meta"><?= $e($trVal($res['status_voiture_nom'])) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= isset($res['quantity']) ? (int) $res['quantity'] : 1 ?></td>
                        <td><?= isset($res['seat_number']) && $res['seat_number'] !== '' ? $e($res['seat_number']) : '—' ?></td>
                        <td><?= number_format((float) $res['total_amount'], 0, ',', ' ') ?> Ar</td>
                        <td><span class="badge <?= $res['status'] === 'annulee' ? 'danger' : 'success' ?>"><?= $e($trVal($res['status'])) ?></span></td>
                        <td><?= $e($res['order_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>

