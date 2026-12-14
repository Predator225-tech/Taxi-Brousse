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
                    <option value="<?= (int) $category['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= $e($trVal($category['name'])) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="status"><?= $e($tr('trips.status', 'Statut')) ?></label>
            <select id="status" name="status">
                <?php foreach (['active' => $tr('common.actives', 'Actifs'), 'inactive' => $tr('common.inactives', 'Inactifs'), 'all' => $tr('common.all_m', 'Tous')] as $value => $label): ?>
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
            <p><?= $e($tr('trips.empty', 'Aucun trajet ne correspond à vos critères de recherche ou de filtre.')) ?></p>
            <a class="button secondary" href="<?= $e($baseUrl) ?>trajets"><?= $e($tr('common.reset_filters', 'Réinitialiser les filtres')) ?></a>
        </div>
    <?php else: ?>
        <?php
            $sortLabels = [
                'name' => $tr('trips.col_trip', 'Trajet'),
                'departure_at' => $tr('trips.col_date', 'Départ prévu'),
                'unit_price' => $tr('trips.col_price', 'Tarif'),
                'created_at' => $tr('trips.sort_created', 'Date de création'),
            ];
            $activeSortLabel = isset($sortLabels[$currentSort]) ? $sortLabels[$currentSort] : $tr('trips.sort_created', 'Date de création');
            $activeDirLabel = $currentDir === 'ASC' ? $tr('trips.sort_asc', 'croissant ↑') : $tr('trips.sort_desc', 'décroissant ↓');
        ?>
        <p class="meta">
            <?= $e($tr('trips.sort_current', 'Tri actuel')) ?> : <strong><?= $e($activeSortLabel) ?></strong> (<?= $e($activeDirLabel) ?>) · <?= $e($tr('trips.sort_hint', 'Cliquez sur un en-tête de colonne (↕) pour changer le tri.')) ?>
        </p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= $sortLink('name', $tr('trips.col_trip', 'Trajet')) ?></th>
                        <th><?= $e($tr('trips.col_from', 'Départ')) ?></th>
                        <th><?= $e($tr('trips.col_to', 'Arrivée')) ?></th>
                        <th><?= $sortLink('departure_at', $tr('trips.col_date', 'Départ prévu')) ?></th>
                        <th><?= $sortLink('unit_price', $tr('trips.col_price', 'Tarif')) ?></th>
                        <th><?= $e($tr('trips.col_seats', 'Places')) ?></th>
                        <th><?= $e($tr('trips.col_status', 'Statut')) ?></th>
                        <th><?= $e($tr('trips.col_action', 'Action')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $trajet): ?>
                    <tr>
                        <td><a href="<?= $e($baseUrl) ?>trajets/<?= (int) $trajet['id'] ?>"><strong><?= $e($trajet['name']) ?></strong></a><br><span class="meta"><?= isset($trajet['code']) && $trajet['code'] !== '' ? $e($trajet['code']) : $e($tr('common.no_code', 'Sans code')) ?> · <?= isset($trajet['category_name']) && $trajet['category_name'] !== '' ? $e($trVal($trajet['category_name'])) : $e($tr('common.no_category', 'Sans catégorie')) ?></span></td>
                        <td><?= $e($trajet['departure_city']) ?></td>
                        <td><?= $e($trajet['arrival_city']) ?></td>
                        <td><?= isset($trajet['departure_at']) && $trajet['departure_at'] !== '' ? $e($trajet['departure_at']) : '—' ?></td>
                        <td><?= number_format((float) $trajet['unit_price'], 0, ',', ' ') ?> Ar</td>
                        <td><?= (int) $trajet['available_seats'] ?></td>
                        <td><?php if ((int) $trajet['is_active'] === 1): ?><span class="badge success"><?= $e($tr('common.active', 'Actif')) ?></span><?php else: ?><span class="badge"><?= $e($tr('common.inactive', 'Inactif')) ?></span><?php endif; ?></td>
                        <td>
                            <?php if ((int) $trajet['is_active'] === 1 && (int) $trajet['available_seats'] > 0): ?>
                                <a class="button" href="<?= $e($baseUrl) ?>reservations/create?trajet_id=<?= (int) $trajet['id'] ?>"><?= $e($tr('trips.book_row', 'Réserver')) ?></a>
                            <?php else: ?>
                                <span class="muted"><?= $e($tr('trips.unavailable', 'Indisponible')) ?></span>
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
            'q' => isset($filters['q']) ? $filters['q'] : '',
            'category_id' => isset($filters['category_id']) ? $filters['category_id'] : '',
            'status' => isset($filters['status']) ? $filters['status'] : 'active',
            'date' => $filterDate,
            'sort' => isset($filters['sort']) ? $filters['sort'] : 'created_at',
            'dir' => isset($filters['dir']) ? $filters['dir'] : 'DESC',
            'per_page' => isset($filters['per_page']) ? $filters['per_page'] : 10,
        ];
        ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($currentPage > 1): ?>
                <?php $pageParams['page'] = $currentPage - 1; ?>
                <a class="button secondary" href="?<?= $e(http_build_query($pageParams)) ?>"><?= $e($tr('common.prev', 'Précédent')) ?></a>
            <?php endif; ?>
            <span class="current"><?= $e($tr('common.page', 'Page')) ?> <?= $currentPage ?> / <?= $totalPages ?></span>
            <?php if ($currentPage < $totalPages): ?>
                <?php $pageParams['page'] = $currentPage + 1; ?>
                <a class="button secondary" href="?<?= $e(http_build_query($pageParams)) ?>"><?= $e($tr('common.next', 'Suivant')) ?></a>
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
