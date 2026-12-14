<?php
/** @var \Closure(mixed): string $e */
$pageTitle = 'Utilisateurs — Taxi-Brousse';
$items = $pagination['items'] ?? [];
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$currentPage = (int) ($pagination['page'] ?? 1);
$filters = $filters ?? ['q' => '', 'status' => 'active', 'per_page' => 10];
include __DIR__ . '/../header.php';
$isAdmin = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && $authUser['role'] === 'administrateur';
?>
<div class="toolbar">
    <div>
        <h1><?= $e($tr('users.title', 'Utilisateurs')) ?></h1>
        <p class="muted"><?= (int) (isset($pagination['total']) ? $pagination['total'] : 0) ?> <?= $e($tr('common.results', 'résultat(s)')) ?></p>
    </div>
    <div class="actions">
        <?php if ($isAdmin): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>admin/utilisateurs"><?= $e($tr('users.manage_roles', 'Ajouter un gestionnaire / rôles')) ?></a>
        <?php endif; ?>
        <a class="button" href="<?= $e($baseUrl) ?>clients/create"><?= $e($tr('users.new', 'Nouvel utilisateur')) ?></a>
    </div>
</div>
<?php if (!empty($flash)): ?>
    <div class="notice <?= (isset($flash['type']) && $flash['type'] === 'error') ? 'error' : 'success' ?>"><?= isset($flash['message']) ? $e($flash['message']) : '' ?></div>
<?php endif; ?>
<section class="card">
    <form class="filters" method="get" action="<?= $e($baseUrl) ?>clients">
        <div class="filter-field search">
            <label for="q"><?= $e($tr('common.search', 'Recherche')) ?></label>
            <input id="q" name="q" value="<?= isset($filters['q']) ? $e($filters['q']) : '' ?>" placeholder="<?= $e($tr('clients.search_ph', 'Nom, téléphone, CIN ou adresse')) ?>">
        </div>
        <div class="filter-field">
            <label for="status"><?= $e($tr('common.status', 'Statut')) ?></label>
            <select id="status" name="status">
                <?php foreach (['active' => $tr('common.actives', 'Actifs'), 'deleted' => $tr('common.deleted_plural', 'Supprimés'), 'all' => $tr('common.all_m', 'Tous')] as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= (isset($filters['status']) ? $filters['status'] : 'active') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="per_page"><?= $e($tr('common.per_page', 'Par page')) ?></label>
            <select id="per_page" name="per_page">
                <?php foreach ([5, 10, 20, 50] as $amount): ?>
                    <option value="<?= $amount ?>" <?= (int) (isset($filters['per_page']) ? $filters['per_page'] : 10) === $amount ? 'selected' : '' ?>><?= $amount ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit"><?= $e($tr('common.filter', 'Filtrer')) ?></button>
    </form>
</section>
<section class="card">
    <?php if ($items === []): ?>
        <p class="empty"><?= $e($tr('clients.empty', 'Aucun client ne correspond à la recherche.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= $e($tr('clients.col_name', 'Nom')) ?></th>
                        <th><?= $e($tr('clients.col_role', 'Catégorie / Rôle')) ?></th>
                        <th><?= $e($tr('clients.col_phone', 'Téléphone')) ?></th>
                        <th><?= $e($tr('clients.col_cin', 'CIN / Identifiant')) ?></th>
                        <th><?= $e($tr('common.status', 'Statut')) ?></th>
                        <th><?= $e($tr('common.actions', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $customer): ?>
                    <?php
                    $roleLabel = 'client';
                    if (isset($customer['user_role']) && $customer['user_role'] !== null && $customer['user_role'] !== '') {
                        $roleLabel = (string) $customer['user_role'];
                    }
                    ?>
                    <tr>
                        <td><a href="<?= $e($baseUrl) ?>clients/<?= (int) $customer['id'] ?>"><strong><?= $e($customer['full_name']) ?></strong></a></td>
                        <td><span class="badge"><?= $e($trVal($roleLabel)) ?></span></td>
                        <td><?= isset($customer['phone']) && $customer['phone'] !== '' ? $e($customer['phone']) : '—' ?></td>
                        <td><?= isset($customer['cin_or_id']) && $customer['cin_or_id'] !== '' ? $e($customer['cin_or_id']) : '—' ?></td>
                        <td>
                            <?php if ((int) $customer['is_deleted'] === 1): ?>
                                <span class="badge danger"><?= $e($tr('common.deleted', 'Supprimé')) ?></span>
                            <?php else: ?>
                                <span class="badge success"><?= $e($tr('common.active', 'Actif')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="<?= $e($baseUrl) ?>clients/<?= (int) $customer['id'] ?>"><?= $e($tr('common.detail', 'Détail')) ?></a>
                            <?php if ((int) $customer['is_deleted'] !== 1): ?>
                                <a href="<?= $e($baseUrl) ?>clients/<?= (int) $customer['id'] ?>/edit"><?= $e($tr('common.edit', 'Modifier')) ?></a>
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
            'status' => isset($filters['status']) ? $filters['status'] : 'active',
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
<?php include __DIR__ . '/../footer.php'; ?>
