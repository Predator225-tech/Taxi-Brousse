<?php
/** @var \Closure(mixed): string $e */
/** @var array<string, mixed> $voiture */
/** @var array<int, array<string, mixed>> $disponibilites */
include __DIR__ . '/../../header.php';
?>
<div class="toolbar">
    <div>
        <p class="meta"><a href="<?= $e($base_url ?? '/') ?>admin/voitures">← Retour aux voitures</a></p>
        <h1><?= $e($voiture['numero_immatriculation']) ?></h1>
    </div>
    <div class="actions">
        <a class="button secondary" href="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/edit">Modifier</a>
        <a class="button danger" href="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/delete">Supprimer</a>
    </div>
</div>
<?php if (!empty($flash)): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
<?php endif; ?>
<section class="card">
    <h2>Informations</h2>
    <dl>
        <dt>Marque et modèle</dt><dd><?= $e($voiture['marque']) ?> <?= $e($voiture['modele']) ?></dd>
        <dt>Nombre de places</dt><dd><?= (int) $voiture['places'] ?></dd>
        <dt>Catégorie</dt><dd><?= $e($voiture['statut_nom']) ?></dd>
        <dt>Tarif de la catégorie</dt><dd><?= number_format((float) $voiture['statut_prix'], 0, ',', ' ') ?> Ar</dd>
    </dl>
</section>
<section class="card">
    <h2>Disponibilités par date et heure</h2>
    <?php if ($disponibilites === []): ?>
        <p class="empty">Aucun créneau défini pour cette voiture.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Créneau</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($disponibilites as $disponibilite): ?>
                    <tr>
                        <td>
                            <form method="post" action="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/disponibilites/<?= (int) $disponibilite['id'] ?>">
                                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <label class="sr-only" for="date-<?= (int) $disponibilite['id'] ?>">Date et heure</label>
                                <input id="date-<?= (int) $disponibilite['id'] ?>" name="date_heure" type="datetime-local" value="<?= $e(substr(str_replace(' ', 'T', (string) $disponibilite['date_heure']), 0, 16)) ?>" required>
                                <label class="sr-only" for="disponible-<?= (int) $disponibilite['id'] ?>">Disponibilité</label>
                                <select id="disponible-<?= (int) $disponibilite['id'] ?>" name="disponible">
                                    <option value="1" <?= (int) $disponibilite['disponible'] === 1 ? 'selected' : '' ?>>Disponible</option>
                                    <option value="0" <?= (int) $disponibilite['disponible'] === 0 ? 'selected' : '' ?>>Indisponible</option>
                                </select>
                                <button type="submit">Enregistrer</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/disponibilites/<?= (int) $disponibilite['id'] ?>/delete">
                                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <button class="danger" type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<section class="card">
    <h2>Ajouter un créneau</h2>
    <form method="post" action="<?= $e($base_url ?? '/') ?>admin/voitures/<?= (int) $voiture['id'] ?>/disponibilites">
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <div class="form-grid">
            <div class="field">
                <label for="new-date">Date et heure *</label>
                <input id="new-date" name="date_heure" type="datetime-local" required>
            </div>
            <div class="field">
                <label for="new-disponible">État *</label>
                <select id="new-disponible" name="disponible" required>
                    <option value="1">Disponible</option>
                    <option value="0">Indisponible</option>
                </select>
            </div>
        </div>
        <button type="submit">Ajouter le créneau</button>
    </form>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
