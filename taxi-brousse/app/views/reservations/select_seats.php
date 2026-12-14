<?php
/** @var \Closure(mixed): string $e */
/** @var string $baseUrl */
/** @var string $cspNonce */
/** @var array<string, mixed> $trajet */
/** @var array<int, array<string, mixed>> $creneaux */
/** @var array<int, string> $takenSeats */
/** @var array<string, mixed> $booking */
$pageTitle = 'Choisir créneau et places — Taxi-Brousse';
$tariffSlug = strtolower((string) $trajet['status_voiture_nom']);
$bannerClass = in_array($tariffSlug, ['standard', 'classe', 'premium'], true)
    ? 'tariff-bg-' . $tariffSlug
    : 'tariff-bg-default';
$pageBackdropClass = in_array($tariffSlug, ['standard', 'classe', 'premium'], true)
    ? 'backdrop-fleet-' . $tariffSlug
    : 'backdrop-fleet-standard';
include __DIR__ . '/../header.php';

$quantity = (int) $booking['quantity'];
$unitPrice = (int) $trajet['unit_price'];
$totalAmount = $unitPrice * $quantity;
$defaultSlotId = !empty($creneaux) ? (int) $creneaux[0]['id'] : 0;
$defaultCapacity = !empty($creneaux) ? (int) $creneaux[0]['places'] : 16;
?>
<div class="form-shell">
    <section class="photo-banner immersive-head <?= $e($bannerClass) ?>">
        <p class="meta">
            <a href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $booking['product_id'] ?>&status_voiture_id=<?= (int) $booking['status_voiture_id'] ?>">
                <?= $e($tr('bookings.back_edit_info', '← Modifier les informations de réservation')) ?>
            </a>
        </p>
        <h1><?= $e($tr('bookings.seats_page_title', 'Choisir le créneau et vos places')) ?></h1>
        <p class="muted">
            <?= $e($tr('bookings.step2_of_2', 'Étape 2 / 2')) ?> · <strong><?= $e($trajet['name']) ?></strong>
            · <?= $e($tr('bookings.category_prefix', 'Catégorie')) ?> <strong><?= $e($trVal($trajet['status_voiture_nom'])) ?></strong>
            · <?= $quantity ?> <?= $e($tr('bookings.seats_unit', 'place(s)')) ?> · <?= $e($tr('bookings.col_total', 'Total')) ?> : <strong><?= number_format((float) $totalAmount, 0, ',', ' ') ?> Ar</strong>
        </p>
    </section>

    <section class="card immersive-body">

        <?php if (empty($creneaux)): ?>
            <div class="notice error">
                <?= $e($tr('bookings.no_slots', 'Aucun créneau de voiture n’est disponible actuellement pour la catégorie')) ?> <strong><?= $e($trVal($trajet['status_voiture_nom'])) ?></strong>.
            </div>
            <div class="actions">
                <a class="button secondary" href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $booking['product_id'] ?>">
                    <?= $e($tr('bookings.choose_other_cat', 'Choisir une autre catégorie')) ?>
                </a>
            </div>
        <?php else: ?>
            <form id="confirm-booking-form" method="post" action="<?= $e($baseUrl) ?>reservations">
                <input type="hidden" name="product_id" value="<?= (int) $booking['product_id'] ?>">
                <input type="hidden" name="status_voiture_id" value="<?= (int) $booking['status_voiture_id'] ?>">
                <input type="hidden" name="quantity" value="<?= $quantity ?>">
                <input type="hidden" name="customer_name" value="<?= $e($booking['customer_name']) ?>">
                <input type="hidden" name="customer_phone" value="<?= $e($booking['customer_phone']) ?>">
                <input type="hidden" name="customer_cin" value="<?= $e($booking['customer_cin']) ?>">
                <input type="hidden" name="notes" value="<?= $e($booking['notes']) ?>">
                <input type="hidden" name="idempotency_key" value="<?= isset($idempotencyKey) ? $e($idempotencyKey) : '' ?>">
                <input type="hidden" id="selected-seats-input" name="seat_number" value="">

                <div class="form-section">
                    <p class="form-section-title"><?= $e($tr('bookings.slots_section', '1. Créneaux de voitures disponibles')) ?></p>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th><?= $e($tr('bookings.col_choice', 'Choix')) ?></th>
                                    <th><?= $e($tr('bookings.col_datetime', 'Date et heure')) ?></th>
                                    <th><?= $e($tr('bookings.col_vehicle', 'Voiture')) ?></th>
                                    <th><?= $e($tr('bookings.col_plate', 'Immatriculation')) ?></th>
                                    <th><?= $e($tr('bookings.col_capacity', 'Capacité')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($creneaux as $index => $creneau): ?>
                                <?php $isFirst = ($index === 0); ?>
                                <tr
                                    class="slot-row <?= $isFirst ? 'selected' : '' ?>"
                                    data-slot-id="<?= (int) $creneau['id'] ?>"
                                    data-capacity="<?= (int) $creneau['places'] ?>"
                                >
                                    <td>
                                        <input
                                            type="radio"
                                            name="disponibilite_voiture_id"
                                            value="<?= (int) $creneau['id'] ?>"
                                            <?= $isFirst ? 'checked' : '' ?>
                                            required
                                        >
                                    </td>
                                    <td><strong><?= $e($creneau['date_heure']) ?></strong></td>
                                    <td><?= $e($creneau['marque']) ?> <?= $e($creneau['modele']) ?></td>
                                    <td><span class="badge"><?= $e($creneau['numero_immatriculation']) ?></span></td>
                                    <td><?= (int) $creneau['places'] ?> <?= $e($tr('bookings.seats_plural', 'places')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="form-section">
                    <p class="form-section-title"><?= $e($tr('bookings.pick_seats_prefix', '2. Choisissez vos')) ?> <?= $quantity ?> <?= $e($tr('bookings.pick_seats_suffix', 'place(s) dans la voiture')) ?></p>

                    <div class="seat-legend">
                        <span class="seat-legend-item"><span class="seat-dot free"></span> <?= $e($tr('bookings.legend_free', 'Libre')) ?></span>
                        <span class="seat-legend-item"><span class="seat-dot selected"></span> <?= $e($tr('bookings.legend_selected', 'Sélectionnée')) ?></span>
                        <span class="seat-legend-item"><span class="seat-dot occupied"></span> <?= $e($tr('bookings.legend_occupied', 'Occupée')) ?></span>
                        <span class="seat-legend-item"><span class="seat-dot driver"></span> <?= $e($tr('bookings.legend_driver', 'Chauffeur')) ?></span>
                    </div>

                    <div class="cabin">
                        <div class="cabin-windshield"><?= $e($tr('bookings.windshield', 'Avant du Taxi-Brousse (Pare-brise)')) ?></div>
                        <div id="cabin-seats"></div>
                    </div>

                    <div id="seat-summary" class="seat-summary">
                        <?= $e($tr('bookings.selected_seats_label', 'Places sélectionnées')) ?> : 0 / <?= $quantity ?>
                    </div>
                    <div id="seat-limit-notice" class="notice error" hidden></div>
                </div>

                <div class="actions">
                    <button id="confirm-btn" type="submit" disabled><?= $e($tr('bookings.confirm_btn', 'Confirmer la réservation')) ?></button>
                    <a class="button secondary" href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>

<?php if (!empty($creneaux)): ?>
<script nonce="<?= $e($cspNonce) ?>">
(function () {
    var maxSeats = <?= $quantity ?>;
    var takenSeats = <?= json_encode(array_values($takenSeats)) ?>;
    var takenMap = {};
    for (var i = 0; i < takenSeats.length; i++) {
        takenMap[takenSeats[i]] = true;
    }

    var selectedSeats = [];
    var cabinContainer = document.getElementById('cabin-seats');
    var summaryEl = document.getElementById('seat-summary');
    var noticeEl = document.getElementById('seat-limit-notice');
    var hiddenInput = document.getElementById('selected-seats-input');
    var confirmBtn = document.getElementById('confirm-btn');
    var slotRows = document.querySelectorAll('.slot-row');

    var seatLabel = <?= json_encode($tr('bookings.selected_seats_label', 'Places sélectionnées')) ?>;
    var seatLimitMsg = <?= json_encode($tr('bookings.seat_limit_msg', 'Vous avez déjà choisi toutes vos places. Cliquez sur une place sélectionnée pour la libérer.')) ?>;
    var seatOccupiedTip = <?= json_encode($tr('bookings.seat_occupied_tip', 'Place déjà occupée')) ?>;

    function updateSummary() {
        hiddenInput.value = selectedSeats.join(', ');
        if (selectedSeats.length > 0) {
            summaryEl.textContent = seatLabel + ' : ' + selectedSeats.length + ' / ' + maxSeats + ' (' + selectedSeats.join(', ') + ')';
        } else {
            summaryEl.textContent = seatLabel + ' : 0 / ' + maxSeats;
        }
        confirmBtn.disabled = (selectedSeats.length !== maxSeats);
    }

    function showLimitMessage(msg) {
        if (!msg) {
            noticeEl.hidden = true;
            noticeEl.textContent = '';
            return;
        }
        noticeEl.textContent = msg;
        noticeEl.hidden = false;
    }

    function toggleSeat(code, btn) {
        var idx = selectedSeats.indexOf(code);
        if (idx !== -1) {
            selectedSeats.splice(idx, 1);
            btn.classList.remove('selected');
            showLimitMessage('');
            updateSummary();
            return;
        }

        if (selectedSeats.length >= maxSeats) {
            showLimitMessage(seatLimitMsg);
            return;
        }

        selectedSeats.push(code);
        btn.classList.add('selected');
        showLimitMessage('');
        updateSummary();
    }

    function createSeatButton(code) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'seat-btn';
        btn.textContent = code;

        if (takenMap[code]) {
            btn.classList.add('occupied');
            btn.disabled = true;
            btn.title = seatOccupiedTip;
        } else {
            if (selectedSeats.indexOf(code) !== -1) {
                btn.classList.add('selected');
            }
            btn.addEventListener('click', function () {
                toggleSeat(code, btn);
            });
        }
        return btn;
    }

    function renderCabin(capacity) {
        cabinContainer.innerHTML = '';
        var total = Math.max(4, parseInt(capacity, 10) || 16);

        // Rangée avant : Chauffeur + 2 places (A1, A2)
        var frontRow = document.createElement('div');
        frontRow.className = 'cabin-row front-row';

        var driverBox = document.createElement('button');
        driverBox.type = 'button';
        driverBox.className = 'seat-btn driver';
        driverBox.disabled = true;
        driverBox.textContent = <?= json_encode($tr('bookings.legend_driver', 'Chauffeur')) ?>;
        frontRow.appendChild(driverBox);

        var aisleFront = document.createElement('div');
        aisleFront.className = 'cabin-aisle';
        aisleFront.setAttribute('aria-hidden', 'true');
        frontRow.appendChild(aisleFront);

        frontRow.appendChild(createSeatButton('A1'));
        frontRow.appendChild(createSeatButton('A2'));
        cabinContainer.appendChild(frontRow);

        var placed = 2;
        var rowLetters = ['B', 'C', 'D', 'E', 'F', 'G', 'H'];
        var rIdx = 0;

        while (placed < total && rIdx < rowLetters.length) {
            var row = document.createElement('div');
            row.className = 'cabin-row';
            for (var col = 1; col <= 4 && placed < total; col++) {
                if (col === 3) {
                    var aisle = document.createElement('div');
                    aisle.className = 'cabin-aisle';
                    aisle.setAttribute('aria-hidden', 'true');
                    if (rIdx === 1) {
                        aisle.textContent = <?= json_encode($htmlLang === 'en' ? 'Aisle' : 'Couloir') ?>;
                    }
                    row.appendChild(aisle);
                }
                var code = rowLetters[rIdx] + col;
                row.appendChild(createSeatButton(code));
                placed++;
            }
            cabinContainer.appendChild(row);
            rIdx++;
        }

        updateSummary();
    }

    for (var s = 0; s < slotRows.length; s++) {
        (function (row) {
            row.addEventListener('click', function () {
                for (var j = 0; j < slotRows.length; j++) {
                    slotRows[j].classList.remove('selected');
                }
                row.classList.add('selected');
                var radio = row.querySelector('input[type="radio"]');
                if (radio) {
                    radio.checked = true;
                }
                selectedSeats = [];
                showLimitMessage('');
                renderCabin(row.getAttribute('data-capacity'));
            });
        })(slotRows[s]);
    }

    renderCabin(<?= $defaultCapacity ?>);
})();
</script>
<?php endif; ?>
<?php include __DIR__ . '/../footer.php'; ?>
