<?php
/** @var \Closure(mixed): string $e */
/** @var string $baseUrl */
/** @var array<int, array<string, mixed>> $trajets */
/** @var int $selectedTrajetId */
/** @var int $selectedStatusId */
$pageTitle = 'Réserver un trajet — Taxi-Brousse';
$formValues = is_array($formValues ?? null) ? $formValues : [];
$errors = is_array($errors ?? null) ? $errors : [];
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
<div class="form-shell">
    <section class="card">
        <p class="meta"><a href="<?= $e($baseUrl) ?>trajets">← Retour aux trajets</a></p>
        <h1>Réserver un trajet</h1>
        <p class="muted">Sélectionnez votre trajet et complétez les détails de votre réservation.</p>

        <?php if (isset($errors['global'])): ?>
            <div class="notice error"><?= $e($errors['global']) ?></div>
        <?php endif; ?>

        <?php if ($selectedTrajet === null): ?>
            <form method="get" action="<?= $e($baseUrl) ?>reservations/create">
                <div class="field">
                    <label for="choose-product">Trajet</label>
                    <select id="choose-product" name="trajet_id" required>
                        <option value="">-- Choisir un trajet --</option>
                        <?php foreach ($trajets as $trajet): ?>
                            <option value="<?= (int) $trajet['id'] ?>" <?= (int) ($formValues['product_id'] ?? 0) === (int) $trajet['id'] ? 'selected' : '' ?>>
                                <?= $e($trajet['name']) ?> (à partir de <?= number_format((float) $trajet['unit_price'], 0, ',', ' ') ?> Ar)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['product_id'])): ?><small><?= $e($errors['product_id']) ?></small><?php endif; ?>
                </div>
                <button type="submit">Choisir ce trajet</button>
            </form>
        <?php elseif (empty($selectedTrajet['tarifs'])): ?>
            <div class="notice error">Aucun tarif par catégorie n’est configuré pour ce trajet. Contactez un gestionnaire.</div>
            <a class="button secondary" href="<?= $e($baseUrl) ?>reservations/create">Choisir un autre trajet</a>
        <?php else: ?>
            <p class="meta">
                Trajet choisi : <strong><?= $e($selectedTrajet['name']) ?></strong>
                · <a href="<?= $e($baseUrl) ?>reservations/create">Changer de trajet</a>
            </p>
        <?php endif; ?>

        <?php if ($selectedTrajet !== null && !empty($selectedTrajet['tarifs'])): ?>
        <form method="post" action="<?= $e($baseUrl) ?>reservations">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <div class="form-section">
                <p class="form-section-title">1. Catégorie et places</p>

                <div class="field">
                    <input type="hidden" name="product_id" value="<?= (int) $selectedTrajet['id'] ?>">
                    <label for="status_voiture_id">Catégorie de voiture et tarif</label>
                    <select id="status_voiture_id" name="status_voiture_id" required>
                        <option value="">-- Choisir une catégorie --</option>
                        <?php foreach ($selectedTrajet['tarifs'] as $tarif): ?>
                            <option value="<?= (int) $tarif['status_voiture_id'] ?>" <?= (int) $selectedStatusId === (int) $tarif['status_voiture_id'] ? 'selected' : '' ?>>
                                <?= $e($tarif['status_voiture_nom']) ?> — <?= number_format((float) $tarif['prix'], 0, ',', ' ') ?> Ar
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['status_voiture_id'])): ?><small><?= $e($errors['status_voiture_id']) ?></small><?php endif; ?>
                </div>
                <p class="meta"><?= (int) $selectedTrajet['available_seats'] ?> place(s) disponible(s) sur ce trajet.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="quantity">Nombre de places</label>
                        <input id="quantity" type="number" name="quantity" min="1" step="1" value="<?= $e($formValues['quantity'] ?? 1) ?>" required>
                        <?php if (isset($errors['quantity'])): ?><small><?= $e($errors['quantity']) ?></small><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="seat_number">Numéro de siège (optionnel)</label>
                        <input id="seat_number" type="text" name="seat_number" value="<?= $e($formValues['seat_number'] ?? '') ?>" maxlength="16" list="seat-suggestions" placeholder="Ex: A1">
                        <?php if (isset($errors['seat_number'])): ?><small><?= $e($errors['seat_number']) ?></small><?php endif; ?>
                        <?php if (isset($seatSuggestions) && is_array($seatSuggestions)): ?>
                            <datalist id="seat-suggestions">
                                <?php foreach ($seatSuggestions as $seat): ?>
                                    <option value="<?= $e($seat) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <p class="form-section-title">2. Informations du voyageur</p>

                <div class="field">
                    <label for="customer_name">Nom du voyageur (Client)</label>
                    <input
                        id="customer_name"
                        type="text"
                        name="customer_name"
                        value="<?= $e($formValues['customer_name'] ?? $prefilledName) ?>"
                        maxlength="150"
                        <?= $prefilledName !== '' ? 'readonly' : 'required' ?>
                    >
                    <?php if (isset($errors['customer_name'])): ?><small><?= $e($errors['customer_name']) ?></small><?php endif; ?>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="customer_phone">Téléphone (optionnel)</label>
                        <input
                            id="customer_phone"
                            type="text"
                            name="customer_phone"
                            value="<?= $e($formValues['customer_phone'] ?? ($defaultPhone ?? '')) ?>"
                            maxlength="32"
                            placeholder="Ex: 034 00 000 00"
                        >
                        <?php if (isset($errors['customer_phone'])): ?><small><?= $e($errors['customer_phone']) ?></small><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="customer_cin">CIN / Identifiant (optionnel)</label>
                        <input
                            id="customer_cin"
                            type="text"
                            name="customer_cin"
                            value="<?= $e($formValues['customer_cin'] ?? ($defaultCin ?? '')) ?>"
                            maxlength="64"
                            placeholder="Ex: 101 234 567 890"
                        >
                        <?php if (isset($errors['customer_cin'])): ?><small><?= $e($errors['customer_cin']) ?></small><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <p class="form-section-title">3. Remarques</p>

                <div class="field">
                    <label for="notes">Notes (optionnel)</label>
                    <textarea id="notes" name="notes" maxlength="1000" placeholder="Bagages, point de ramassage, remarques..."><?= $e($formValues['notes'] ?? '') ?></textarea>
                    <?php if (isset($errors['notes'])): ?><small><?= $e($errors['notes']) ?></small><?php endif; ?>
                </div>
            </div>

            <div class="actions">
                <button type="submit">Confirmer la réservation</button>
                <a class="button secondary" href="<?= $e($baseUrl) ?>trajets">Annuler</a>
            </div>
        </form>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
