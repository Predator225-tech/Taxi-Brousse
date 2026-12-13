<?php
/** @var \Closure(mixed): string $e */
/** @var array<int, array<string, mixed>> $categories */
$pageTitle = 'Trajets — Taxi-Brousse';
$items = $pagination['items'] ?? [];
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$currentPage = (int) ($pagination['page'] ?? 1);
include __DIR__ . '/../header.php';
$isManager = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);

$currentSort = isset($filters['sort']) ? (string) $filters['sort'] : 'created_at';
$currentDir = isset($filters['dir']) ? (string) $filters['dir'] : 'DESC';
$filterDate = isset($filters['date']) ? (string) $filters['date'] : '';

$baseParams = [
    'q' => isset($filters['q']) ? (string) $filters['q'] : '',
    'category_id' => isset($filters['category_id']) ? (string) $filters['category_id'] : '',
    'status' => isset($filters['status']) ? (string) $filters['status'] : 'active',
    'date' => $filterDate,
    'per_page' => isset($filters['per_page']) ? (int) $filters['per_page'] : 10,
];

$sortLink = static function (string $column, string $label) use ($baseParams, $currentSort, $currentDir, $e): string {
    $nextDir = 'ASC';
    $arrow = ' ↕';
    if ($currentSort === $column) {
        if ($currentDir === 'ASC') {
            $nextDir = 'DESC';
            $arrow = ' ↑';
        }else{
            $nextDir = 'ASC';
            $arrow =  ' ↓';
        }
    }

    $nextLabel = $nextDir === 'ASC' ? 'ordre croissant' : 'ordre decroissant';
    $tooltip = 'Cliquer pour trier par' . $label . '(' . $nextLabel . ')';

    $params = $baseParams;
    $params['sort'] = $column;
    $params['dir'] = $nextDir;
    $params['page'] = 1;

    return '<a href="?' . $e(http_build_query($params)) . '">' . $e($label) . $arrow . '</a>';
};
?>
<section class="photo-banner trajets-hero">
    <div>
        <h1><?= $e($tr('trips.title', 'Trajets & Billetterie')) ?></h1>
        <p class="muted"><?= (int) ($pagination['total'] ?? 0) ?> <?= $e($tr('trips.count', 'trajet(s)')) ?> · <?= $e($tr('home.subtitle', 'Consultez les départs et tarifs en temps réel et réservez votre place.')) ?></p>
    </div>
    <?php if ($isManager): ?>
        <a class="button" href="<?= $e($baseUrl) ?>trajets/create"><?= $e($tr('trips.new', 'Nouveau trajet')) ?></a>
    <?php else: ?>
        <a class="button" href="<?= $e($baseUrl) ?>reservations/create"><?= $e($tr('trips.book', 'Réserver un trajet')) ?></a>
    <?php endif; ?>
</section>
<?php if (!empty($flash)): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
<?php endif; ?>
<section class="card">
    <form class="filters" method="get" action="<?= $e($base_url ?? '/') ?>trajets">
        <div class="filter-field search">
            <label for="q"><?= $e($tr('trips.search', 'Recherche')) ?></label>
            <input id="q" name="q" value="<?= $e($filters['q'] ?? '') ?>" placeholder="<?= $e($tr('trips.search_ph', 'Trajet, code, ville, véhicule')) ?>">
        </div>
        <div class="filter-field">
            <label for="category_id"><?= $e($tr('trips.category', 'Catégorie')) ?></label>
            <select id="category_id" name="category_id">
                <option value=""><?= $e($tr('trips.all', 'Toutes')) ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= $e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="status">Statut</label>
            <select id="status" name="status">
                <?php foreach (['active' => 'Actifs', 'inactive' => 'Inactifs', 'all' => 'Tous'] as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= ($filters['status'] ?? 'active') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="date"><?= $e($tr('trips.date', 'Date de départ')) ?></label>
            <input id="date" type="date" name="date" value="<?= $e($filterDate) ?>">
        </div>
        <input type="hidden" name="sort" value="<?= $e($filters['sort'] ?? 'created_at') ?>">
        <input type="hidden" name="dir" value="<?= $e($filters['dir'] ?? 'DESC') ?>">
        <input type="hidden" name="per_page" value="<?= (int) ($filters['per_page'] ?? 10) ?>">
        <button type="submit"><?= $e($tr('trips.filter', 'Filtrer')) ?></button>
    </form>
</section>
<section class="card">
    <?php if ($items === []): ?>
        <div class="empty">
            <p>Aucun trajet ne correspond à vos critères de recherche ou de filtre.</p>
            <a class="button secondary" href="<?= $e($baseUrl) ?>trajets">Réinitialiser les filtres</a>
        </div>
    <?php else: ?>
        <?php
            $sortLabels = [
                'name' => 'Trajet',
                'departure_at' => 'Départ prévu',
                'unit_price' => 'Tarif',
                'created_at' => 'Date de création',
            ];
            $activeSortLabel = isset($sortLabels[$currentSort]) ? $sortLabels[$currentSort] : 'Date de création';
            $activeDirLabel = $currentDir === 'ASC' ? 'croissant ↑' : 'décroissant ↓';
        ?>
        <p class="meta">
            Tri actuel : <strong><?= $e($activeSortLabel) ?></strong> (<?= $e($activeDirLabel) ?>) · Cliquez sur un en-tête de colonne (↕) pour changer le tri.
        </p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= $sortLink('name', 'Trajet') ?></th>
                        <th> Départ</th>
                        <th> Arrivée </th>
                        <th><?= $sortLink('departure_at', 'Départ prévu') ?></th>
                        <th><?= $sortLink('unit_price', 'Tarif') ?></th>
                        <th> Places </th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $trajet): ?>
                    <tr>
                        <td><a href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>"><strong><?= $e($trajet['name']) ?></strong></a><br><span class="meta"><?= $e($trajet['code'] ?? 'Sans code') ?> · <?= $e($trajet['category_name'] ?? 'Sans catégorie') ?></span></td>
                        <td><?= $e($trajet['departure_city']) ?></td>
                        <td><?= $e($trajet['arrival_city']) ?></td>
                        <td><?= $e($trajet['departure_at'] ?? '—') ?></td>
                        <td><?= number_format((float) $trajet['unit_price'], 0, ',', ' ') ?> Ar</td>
                        <td><?= (int) $trajet['available_seats'] ?></td>
                        <td><?php if ((int) $trajet['is_active'] === 1): ?><span class="badge success">Actif</span><?php else: ?><span class="badge">Inactif</span><?php endif; ?></td>
                        <td>
                            <?php if ((int) $trajet['is_active'] === 1 && (int) $trajet['available_seats'] > 0): ?>
                                <a class="button" href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $trajet['id'] ?>">Réserver</a>
                            <?php else: ?>
                                <span class="muted">Indisponible</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($totalPages > 1): ?>
        <?php
        $pageParams = [
            'q' => $filters['q'] ?? '',
            'category_id' => $filters['category_id'] ?? '',
            'status' => $filters['status'] ?? 'active',
            'date' => isset($filterDate['date']) ? (string) $filters['date'] : '',
            'sort' => $filters['sort'] ?? 'created_at',
            'dir' => $filters['dir'] ?? 'DESC',
            'per_page' => $filters['per_page'] ?? 10,
        ];
        ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($currentPage > 1): ?>
                <?php $pageParams['page'] = $currentPage - 1; ?>
                <a class="button secondary" href="?<?= $e(http_build_query($pageParams)) ?>">Précédent</a>
            <?php endif; ?>
            <span class="current">Page <?= $currentPage ?> / <?= $totalPages ?></span>
            <?php if ($currentPage < $totalPages): ?>
                <?php $pageParams['page'] = $currentPage + 1; ?>
                <a class="button secondary" href="?<?= $e(http_build_query($pageParams)) ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<script nonce="<?= $e($cspNonce) ?>">
(function () {
    var input = document.getElementById('q');
    if (!input || !input.form) {
        return;
    }
    var timer = null;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            input.form.submit();
        }, 400);
    });
})();
</script>
<?php include __DIR__ . '/../footer.php'; ?>
