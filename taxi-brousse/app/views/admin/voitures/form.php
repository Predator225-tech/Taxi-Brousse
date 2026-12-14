<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $voiture */
/** @var array<int, array<string, mixed>> $statuts */
$action = ($mode ?? 'create') === 'create'
    ? ($base_url ?? '/') . 'admin/voitures'
    : ($base_url ?? '/') . 'admin/voitures/' . (int) ($voiture['id'] ?? 0);
include __DIR__ . '/../../header.php';
?>
<section class="card form-shell">
    <p class="meta"><a href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('cars.back', '← Retour aux voitures')) ?></a></p>
    <h1><?= (isset($mode) && $mode === 'edit') ? $e($tr('common.edit', 'Modifier')) : $e($tr('cars.add_btn', 'Ajouter une voiture')) ?></h1>
    <?php if (isset($errors['global'])): ?><div class="notice error"><?= $e($errors['global']) ?></div><?php endif; ?>
    <form method="post" action="<?= $e($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
        <div class="field">
            <label for="numero_immatriculation"><?= $e($tr('cars.plate_label', 'Numéro d’immatriculation')) ?> *</label>
            <input id="numero_immatriculation" name="numero_immatriculation" maxlength="32" value="<?= isset($voiture['numero_immatriculation']) ? $e($voiture['numero_immatriculation']) : '' ?>" required>
            <?php if (isset($errors['numero_immatriculation'])): ?><small><?= $e($errors['numero_immatriculation']) ?></small><?php endif; ?>
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="marque"><?= $e($tr('cars.brand', 'Marque')) ?> *</label>
                <input id="marque" name="marque" maxlength="100" value="<?= isset($voiture['marque']) ? $e($voiture['marque']) : '' ?>" required>
                <?php if (isset($errors['marque'])): ?><small><?= $e($errors['marque']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="modele"><?= $e($tr('cars.model', 'Modèle')) ?> *</label>
                <input id="modele" name="modele" maxlength="100" value="<?= isset($voiture['modele']) ? $e($voiture['modele']) : '' ?>" required>
                <?php if (isset($errors['modele'])): ?><small><?= $e($errors['modele']) ?></small><?php endif; ?>
            </div>
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="places"><?= $e($tr('cars.seats_count', 'Nombre de places')) ?> *</label>
                <input id="places" name="places" type="number" min="1" step="1" value="<?= isset($voiture['places']) ? (int) $voiture['places'] : 1 ?>" required>
                <?php if (isset($errors['places'])): ?><small><?= $e($errors['places']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="id_statut"><?= $e($tr('bookings.col_category', 'Catégorie')) ?> *</label>
                <select id="id_statut" name="id_statut" required>
                    <option value=""><?= $e($tr('common.choose_category', 'Choisir une catégorie')) ?></option>
                    <?php foreach ($statuts as $statut): ?>
                        <option value="<?= (int) $statut['id'] ?>" <?= (isset($voiture['id_statut']) && (string) $voiture['id_statut'] === (string) $statut['id']) ? 'selected' : '' ?>>
                            <?= $e($trVal($statut['nom'])) ?> — <?= number_format((float) $statut['prix'], 0, ',', ' ') ?> Ar
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['id_statut'])): ?><small><?= $e($errors['id_statut']) ?></small><?php endif; ?>
            </div>
        </div>
        <p class="meta"><?= $e($tr('cars.tariffs_note', 'Les tarifs des catégories se règlent depuis la page « Catégories et tarifs ».')) ?></p>
        <div class="actions">
            <button type="submit"><?= (isset($mode) && $mode === 'edit') ? $e($tr('common.save', 'Enregistrer')) : $e($tr('cars.create_btn', 'Créer la voiture')) ?></button>
            <a class="button secondary" href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('common.cancel', 'Annuler')) ?></a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
