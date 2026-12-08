<?php
$pageTitle = 'Réserver un trajet — Taxi-Brousse';
include __DIR__ . '/../header.php';

$selectedTrajet = null;
if (isset($selectedTrajetId) && (int) $selectedTrajetId > 0) {
    foreach ($trajets as $t) {
        if ((int) $t['id'] === (int) $selectedTrajetId) {
            $selectedTrajet = $t;
            break;
        }
    }
}

$prefilledName = '';
if (isset($authUser) && is_array($authUser) && isset($authUser['full_name'])) {
    $prefilledName = (string) $authUser['full_name'];
}
?>
<div class="card">
    <p class="meta"><a href="<?= $e($baseUrl) ?>trajets">← Retour aux trajets</a></p>
    <h1>Réserver un trajet</h1>

    <?php if (!empty($error)): ?>
        <div class="notice error"><?= $e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= $e($baseUrl) ?>reservations">
        <div class="field">
            <label for="product_id">Trajet</label>
            <?php if ($selectedTrajet !== null): ?>
                <input type="hidden" name="product_id" value="<?= (int) $selectedTrajet['id'] ?>">
                <input
                    id="product_id"
                    type="text"
                    value="<?= $e($selectedTrajet['name']) ?> (<?= number_format((float) $selectedTrajet['unit_price'], 0, ',', ' ') ?> Ar · <?= (int) $selectedTrajet['available_seats'] ?> place(s))"
                    readonly
                >
            <?php else: ?>
                <select id="product_id" name="product_id" required>
                    <option value="">-- Choisir un trajet --</option>
                    <?php foreach ($trajets as $trajet): ?>
                        <option value="<?= (int) $trajet['id'] ?>">
                            <?= $e($trajet['name']) ?>
                            (<?= number_format((float) $trajet['unit_price'], 0, ',', ' ') ?> Ar · <?= (int) $trajet['available_seats'] ?> place(s))
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="customer_name">Nom du voyageur (Client)</label>
            <input
                id="customer_name"
                type="text"
                name="customer_name"
                value="<?= $e($prefilledName) ?>"
                <?= $prefilledName !== '' ? 'readonly' : 'required' ?>
            >
        </div>

        <div class="field">
            <label for="customer_phone">Téléphone du voyageur (optionnel)</label>
            <input
                id="customer_phone"
                type="text"
                name="customer_phone"
                value="<?= isset($defaultPhone) ? $e($defaultPhone) : '' ?>"
                placeholder="Ex: 034 00 000 00"
            >
        </div>

        <div class="field">
            <label for="customer_cin">CIN / Identifiant (optionnel)</label>
            <input
                id="customer_cin"
                type="text"
                name="customer_cin"
                value="<?= isset($defaultCin) ? $e($defaultCin) : '' ?>"
                placeholder="Ex: 101 234 567 890"
            >
        </div>

        <div class="field">
            <label for="quantity">Nombre de places</label>
            <input id="quantity" type="number" name="quantity" min="1" value="1" required>
        </div>

        <div class="field">
            <label for="seat_number">Numéro de siège (optionnel)</label>
            <input id="seat_number" type="text" name="seat_number" list="seat-suggestions" placeholder="Ex: A1">
            <?php if (isset($seatSuggestions) && is_array($seatSuggestions)): ?>
                <datalist id="seat-suggestions">
                    <?php foreach ($seatSuggestions as $seat): ?>
                        <option value="<?= $e($seat) ?>">
                    <?php endforeach; ?>
                </datalist>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="notes">Notes (optionnel)</label>
            <textarea id="notes" name="notes" placeholder="Bagages, remarques..."></textarea>
        </div>

        <button type="submit">Confirmer la réservation</button>
    </form>
</div>
<?php include __DIR__ . '/../footer.php'; ?>

