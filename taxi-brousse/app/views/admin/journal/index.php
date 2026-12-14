<?php
$pageTitle = 'Journal des actions sensibles — Administration';
include __DIR__ . '/../../header.php';
$currentPage = (int) $pagination['page'];
$totalPages = (int) $pagination['total_pages'];
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
    <a href="<?= $e($baseUrl) ?>admin/voitures"><?= $e($tr('nav.admin', 'Administration')) ?></a> ›
    <span><?= $e($tr('journal.crumb', 'Journal d’audit')) ?></span>
</nav>

<div class="toolbar">
    <div>
        <h1><?= $e($tr('journal.title', 'Journal des actions sensibles')) ?></h1>
        <p class="muted"><?= (int) $pagination['total'] ?> <?= $e($tr('journal.sub_suffix', 'événement(s) enregistré(s) — aucune donnée sensible stockée.')) ?></p>
    </div>
</div>

<section class="card">
    <form class="filters" method="get" action="<?= $e($baseUrl) ?>admin/journal">
        <div class="filter-field">
            <label for="action"><?= $e($tr('common.action', 'Action')) ?></label>
            <select id="action" name="action">
                <option value=""><?= $e($tr('common.all_f', 'Toutes')) ?></option>
                <?php foreach ($actions as $act): ?>
                    <option value="<?= $e($act) ?>" <?= $filters['action'] === (string) $act ? 'selected' : '' ?>><?= $e($trVal($act)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="user_id"><?= $e($tr('journal.col_user', 'Utilisateur')) ?></label>
            <select id="user_id" name="user_id">
                <option value=""><?= $e($tr('common.all_m', 'Tous')) ?></option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= (int) $filters['user_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                        <?= $e($u['full_name']) ?> (<?= $e($trVal($u['role'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="date"><?= $e($tr('bookings.col_date', 'Date')) ?></label>
            <input id="date" type="date" name="date" value="<?= $e($filters['date']) ?>">
        </div>

        <button type="submit"><?= $e($tr('common.filter', 'Filtrer')) ?></button>
        <a class="button secondary" href="<?= $e($baseUrl) ?>admin/journal"><?= $e($tr('common.reset', 'Réinitialiser')) ?></a>
    </form>
</section>

<section class="card">
    <?php if (empty($logs)): ?>
        <p class="empty"><?= $e($tr('journal.empty', 'Aucun événement ne correspond aux filtres sélectionnés.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= $e($tr('bookings.col_date', 'Date')) ?></th>
                        <th><?= $e($tr('journal.col_user', 'Utilisateur')) ?></th>
                        <th><?= $e($tr('common.action', 'Action')) ?></th>
                        <th><?= $e($tr('journal.col_entity', 'Entité')) ?></th>
                        <th><?= $e($tr('journal.col_details', 'Détails')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= $e($log['created_at']) ?></td>
                        <td>
                            <?php if (!empty($log['user_name'])): ?>
                                <strong><?= $e($log['user_name']) ?></strong>
                                <span class="meta">(<?= $e($trVal($log['user_role'])) ?>)</span>
                            <?php else: ?>
                                <span class="muted"><?= $e($tr('common.visitor_system', 'Visiteur / Système')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge"><?= $e($trVal($log['action'])) ?></span></td>
                        <td><?= $e($trVal($log['entity_type'])) ?><?= !empty($log['entity_id']) ? ' #' . (int) $log['entity_id'] : '' ?></td>
                        <td><?= !empty($log['details']) ? $e($log['details']) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($totalPages > 1): ?>
        <?php
        $pageParams = [
            'action' => $filters['action'],
            'user_id' => $filters['user_id'] > 0 ? $filters['user_id'] : '',
            'date' => $filters['date'],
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
<?php include __DIR__ . '/../../footer.php'; ?>

