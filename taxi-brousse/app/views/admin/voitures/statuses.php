<?php
/** @var \Closure(mixed): string $e */
/** @var array<int, array<string, mixed>> $statuts */
include __DIR__ . '/../../header.php';
?>
<section class="card">
    <p class="meta"><a href="<?= $e($base_url ?? '/') ?>admin/voitures">← Retour aux voitures</a></p>
    <h1>Catégories et tarifs</h1>
    <p class="muted">Ces tarifs de référence sont exprimés en ariary. Le prix réellement facturé est défini pour chaque trajet et catégorie.</p>
    <?php if (!empty($flash)): ?>
        <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
    <?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Catégorie et tarif de référence</th></tr></thead>
            <tbody>
            <?php foreach ($statuts as $statut): ?>
                <tr>
                    <td>
                        <form class="filters" method="post" action="<?= $e($base_url ?? '/') ?>admin/statuts/<?= (int) $statut['id'] ?>">
                            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                            <strong><?= $e($statut['nom']) ?></strong>
                            <label class="sr-only" for="prix-<?= (int) $statut['id'] ?>">Tarif en ariary</label>
                            <input id="prix-<?= (int) $statut['id'] ?>" name="prix" type="number" min="0" step="1" value="<?= (int) $statut['prix'] ?>" required>
                            <button type="submit">Enregistrer le tarif</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
