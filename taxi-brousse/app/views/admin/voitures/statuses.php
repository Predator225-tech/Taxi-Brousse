<?php
/** @var \Closure(mixed): string $e */
/** @var array<int, array<string, mixed>> $statuts */
$priceValues = is_array($priceValues ?? null) ? $priceValues : [];
$errors = is_array($errors ?? null) ? $errors : [];
include __DIR__ . '/../../header.php';
?>
<section class="card">
    <p class="meta"><a href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('cars.back', '← Retour aux voitures')) ?></a></p>
    <h1><?= $e($tr('cars.categories_btn', 'Catégories et tarifs')) ?></h1>
    <p class="muted"><?= $e($tr('cars.statuts_sub', 'Ces tarifs de référence sont exprimés en ariary. Le prix réellement facturé est défini pour chaque trajet et catégorie.')) ?></p>
    <?php if (!empty($flash)): ?>
        <div class="notice <?= (isset($flash['type']) && $flash['type'] === 'error') ? 'error' : 'success' ?>"><?= isset($flash['message']) ? $e($flash['message']) : '' ?></div>
    <?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= $e($tr('cars.statuts_col', 'Catégorie et tarif de référence')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($statuts as $statut): ?>
                <tr>
                    <td>
                        <form class="filters" method="post" action="<?= $e($baseUrl) ?>admin/statuts/<?= (int) $statut['id'] ?>">
                            <input type="hidden" name="_csrf_token" value="<?= isset($csrfToken) ? $e($csrfToken) : '' ?>">
                            <strong><?= $e($trVal($statut['nom'])) ?></strong>
                            <label class="sr-only" for="prix-<?= (int) $statut['id'] ?>"><?= $e($tr('trips.col_price', 'Tarif')) ?></label>
                            <input id="prix-<?= (int) $statut['id'] ?>" name="prix" type="number" min="0" step="1" value="<?= isset($priceValues[(int) $statut['id']]) ? $e($priceValues[(int) $statut['id']]) : $e($statut['prix']) ?>" required>
                            <?php if (isset($errors[(int) $statut['id']])): ?><small><?= $e($errors[(int) $statut['id']]) ?></small><?php endif; ?>
                            <button type="submit"><?= $e($tr('cars.save_price', 'Enregistrer le tarif')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../../footer.php'; ?>
