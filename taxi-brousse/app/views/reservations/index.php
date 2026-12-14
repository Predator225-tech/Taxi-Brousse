<?php
$pageTitle = 'Réservations — Taxi-Brousse';
include __DIR__ . '/../header.php';
?>
<div class="toolbar">
    <div>
        <h1><?= $e($tr('bookings.title', 'Réservations')) ?></h1>
        <p class="muted"><span id="booking-visible-count"><?= count($reservations) ?></span> <?= $e($tr('bookings.count', 'réservation(s)')) ?></p>
    </div>
    <a class="button" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('bookings.new', 'Nouvelle réservation')) ?></a>
</div>

<section class="card">
    <?php if (empty($reservations)): ?>
        <p class="empty"><?= $e($tr('bookings.empty', 'Aucune réservation enregistrée pour le moment.')) ?></p>
    <?php else: ?>
        <div class="field">
            <label for="booking-trip-filter"><?= $e($tr('bookings.filter_list_label', 'Filtrer par trajet, client, siège ou statut')) ?></label>
            <input
                id="booking-trip-filter"
                type="search"
                autocomplete="off"
                placeholder="<?= $e($tr('bookings.filter_list_ph', 'Tapez une lettre ou une ville : Antsirabe, Toamasina, Premium...')) ?>"
            >
        </div>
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
                <tbody id="booking-table-body">
                <?php foreach ($reservations as $res): ?>
                    <?php
                    $searchHaystack = implode(' ', [
                        isset($res['trajet_name']) ? (string) $res['trajet_name'] : '',
                        isset($res['status_voiture_nom']) ? (string) $res['status_voiture_nom'] : '',
                        isset($res['status_voiture_nom']) ? $trVal($res['status_voiture_nom']) : '',
                        isset($res['customer_name']) ? (string) $res['customer_name'] : '',
                        isset($res['seat_number']) ? (string) $res['seat_number'] : '',
                        isset($res['status']) ? (string) $res['status'] : '',
                        isset($res['status']) ? $trVal($res['status']) : '',
                        isset($res['order_date']) ? (string) $res['order_date'] : '',
                    ]);
                    ?>
                    <tr class="booking-row" data-booking-search="<?= $e($searchHaystack) ?>">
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
        <p id="booking-filter-empty" class="empty" hidden><?= $e($tr('bookings.filter_list_empty', 'Aucune réservation ne correspond à votre filtre.')) ?></p>
    <?php endif; ?>
</section>
<script nonce="<?= $e($cspNonce) ?>">
(function () {
    function normalizeText(str) {
        return (str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }
    var filterInput = document.getElementById('booking-trip-filter');
    var rows = document.querySelectorAll('.booking-row');
    var countEl = document.getElementById('booking-visible-count');
    var emptyEl = document.getElementById('booking-filter-empty');
    if (!filterInput || !rows.length) {
        return;
    }
    function applyFilter() {
        var q = normalizeText(filterInput.value);
        var terms = q === '' ? [] : q.split(/\s+/);
        var visible = 0;
        rows.forEach(function (row) {
            var hay = normalizeText((row.getAttribute('data-booking-search') || '') + ' ' + (row.textContent || ''));
            var match = true;
            for (var i = 0; i < terms.length; i++) {
                if (hay.indexOf(terms[i]) === -1) {
                    match = false;
                    break;
                }
            }
            row.hidden = !match;
            if (match) {
                visible++;
            }
        });
        if (countEl) {
            countEl.textContent = String(visible);
        }
        if (emptyEl) {
            emptyEl.hidden = (visible > 0);
        }
    }
    filterInput.addEventListener('input', applyFilter);
    filterInput.addEventListener('keyup', applyFilter);
    filterInput.addEventListener('search', applyFilter);
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>

