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
    <p class="meta"><a href="<?= $e($base_url ?? '/') ?>admin/voitures">← Retour aux voitures</a></p>
    <h1><?= $e($title ?? 'Voiture') ?></h1>
    <?php if (isset($errors['global'])): ?><div class="notice error"><?= $e($errors['global']) ?></div><?php endif; ?>
    <form method="post" action="<?= $e($action) ?>">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <div class="field">
            <label for="numero_immatriculation">Numéro d’immatriculation *</label>
            <input id="numero_immatriculation" name="numero_immatriculation" maxlength="32" value="<?= $e($voiture['numero_immatriculation'] ?? '') ?>" required>
            <?php if (isset($errors['numero_immatriculation'])): ?><small><?= $e($errors['numero_immatriculation']) ?></small><?php endif; ?>
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="marque">Marque *</label>
                <input id="marque" name="marque" maxlength="100" value="<?= $e($voiture['marque'] ?? '') ?>" required>
                <?php if (isset($errors['marque'])): ?><small><?= $e($errors['marque']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="modele">Modèle *</label>
                <input id="modele" name="modele" maxlength="100" value="<?= $e($voiture['modele'] ?? '') ?>" required>
                <?php if (isset($errors['modele'])): ?><small><?= $e($errors['modele']) ?></small><?php endif; ?>
            </div>
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="places">Nombre de places *</label>
                <input id="places" name="places" type="number" min="1" step="1" value="<?= (int) ($voiture['places'] ?? 1) ?>" required>
                <?php if (isset($errors['places'])): ?><small><?= $e($errors['places']) ?></small><?php endif; ?>
            </div>
            <div class="field">
                <label for="id_statut">Catégorie *</label>
                <select id="id_statut" name="id_statut" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($statuts as $statut): ?>
                        <option value="<?= (int) $statut['id'] ?>" <?= (string) ($voiture['id_statut'] ?? '') === (string) $statut['id'] ? 'selected' : '' ?>>
                            <?= $e($statut['nom']) ?> — <?= number_format((float) $statut['prix'], 0, ',', ' ') ?> Ar
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['id_statut'])): ?><small><?= $e($errors['id_statut']) ?></small><?php endif; ?>
            </div>
        </div>
        <p class="meta">Les tarifs des catégories se règlent depuis la page « Catégories et tarifs ».</p>
        <div class="actions">
            <button type="submit"><?= ($mode ?? 'create') === 'create' ? 'Créer la voiture' : 'Enregistrer' ?></button>
            <a class="button secondary" href="<?= $e($base_url ?? '/') ?>admin/voitures">Annuler</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
