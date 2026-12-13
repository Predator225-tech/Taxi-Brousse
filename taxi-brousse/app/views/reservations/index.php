<?php
$pageTitle = 'Réservations — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="toolbar">
    <div>
        <h1>Réservations</h1>
        <p class="muted"><?= count($reservations) ?> réservation(s)</p>
    </div>
    <a class="button" href="<?= $e($baseUrl) ?>reservations/create">Nouvelle réservation</a>
</div>

<section class="card">
    <?php if (empty($reservations)): ?>
        <p class="empty">Aucune réservation enregistrée pour le moment.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client</th>
                        <th>Trajet</th>
                        <th>Places</th>
                        <th>Siège</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reservations as $res): ?>
                    <tr>
                        <td><a href="<?= $e($baseUrl) ?>reservations/<?= (int) $res['id'] ?>"><strong>#<?= (int) $res['id'] ?></strong></a></td>
                        <td><?= $e($res['customer_name']) ?></td>
                        <td>
                            <?php if (isset($res['trajet_name'])): ?>
                                <strong><?= $e($res['trajet_name']) ?></strong>
                                <?php if (!empty($res['status_voiture_nom'])): ?>
                                    <br><span class="meta"><?= $e($res['status_voiture_nom']) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= isset($res['quantity']) ? (int) $res['quantity'] : 1 ?></td>
                        <td><?= isset($res['seat_number']) && $res['seat_number'] !== '' ? $e($res['seat_number']) : '—' ?></td>
                        <td><?= number_format((float) $res['total_amount'], 0, ',', ' ') ?> Ar</td>
                        <td><span class="badge success"><?= $e($res['status']) ?></span></td>
                        <td><?= $e($res['order_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>

