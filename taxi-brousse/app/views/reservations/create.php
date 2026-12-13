<?php
/** @var \Closure(mixed): string $e */
/** @var string $baseUrl */
/** @var array<int, array<string, mixed>> $trajets */
/** @var int $selectedTrajetId */
/** @var int $selectedStatusId */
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
<div class="form-shell">
    <section class="card">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
            <a href="<?= $e($baseUrl) ?>trajets">Trajets</a> ›
            <span>Nouvelle réservation</span>
        </nav>
        <h1>Réserver un trajet</h1>
        <p class="muted">Étape 1 / 2 : choisissez la catégorie, le nombre de places et les informations du voyageur.</p>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= $e($error) ?></div>
        <?php endif; ?>

        <?php if ($selectedTrajet === null): ?>
            <form method="get" action="<?= $e($baseUrl) ?>reservations/create">
                <div class="field">
                    <label for="choose-product">Trajet</label>
                    <select id="choose-product" name="trajet_id" required>
                        <option value="">-- Choisir un trajet --</option>
                        <?php foreach ($trajets as $trajet): ?>
                            <option value="<?= (int) $trajet['id'] ?>">
                                <?= $e($trajet['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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

            <form method="post" action="<?= $e($baseUrl) ?>reservations/select-seats">
                <input type="hidden" name="product_id" value="<?= (int) $selectedTrajet['id'] ?>">

                <div class="form-section">
                    <p class="form-section-title">1. Catégorie et nombre de places</p>

                    <div class="form-grid">
                        <div class="field">
                            <label for="status_voiture_id">Catégorie de voiture et tarif</label>
                            <select id="status_voiture_id" name="status_voiture_id" required>
                                <option value="">-- Choisir une catégorie --</option>
                                <?php foreach ($selectedTrajet['tarifs'] as $tarif): ?>
                                    <option value="<?= (int) $tarif['status_voiture_id'] ?>" <?= (int) $selectedStatusId === (int) $tarif['status_voiture_id'] ? 'selected' : '' ?>>
                                        <?= $e($tarif['status_voiture_nom']) ?> — <?= number_format((float) $tarif['prix'], 0, ',', ' ') ?> Ar
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label for="quantity">Nombre de places</label>
                            <input
                                id="quantity"
                                type="number"
                                name="quantity"
                                min="1"
                                max="<?= (int) $selectedTrajet['available_seats'] ?>"
                                value="1"
                                required
                            >
                        </div>
                    </div>
                    <p class="meta"><?= (int) $selectedTrajet['available_seats'] ?> place(s) disponible(s) sur ce trajet.</p>
                </div>

                <div class="form-section">
                    <p class="form-section-title">2. Informations du voyageur</p>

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

                    <div class="form-grid">
                        <div class="field">
                            <label for="customer_phone">Téléphone (optionnel)</label>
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
                    </div>
                </div>

                <div class="form-section">
                    <p class="form-section-title">3. Remarques</p>

                    <div class="field">
                        <label for="notes">Notes (optionnel)</label>
                        <textarea id="notes" name="notes" placeholder="Bagages, point de ramassage, remarques..."></textarea>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit">Choisir le créneau et les places →</button>
                    <a class="button secondary" href="<?= $e($baseUrl) ?>trajets">Annuler</a>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>
