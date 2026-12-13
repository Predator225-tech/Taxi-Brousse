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
        <p class="muted"><?= (int) ($pagination['total'] ?? 0) ?> résultat(s)</p>
    </div>
    <div class="actions">
        <?php if ($isAdmin): ?>
            <a class="button secondary" href="<?= $e($baseUrl) ?>admin/utilisateurs"><?= $e($tr('users.manage_roles', 'Ajouter un gestionnaire / rôles')) ?></a>
        <?php endif; ?>
        <a class="button" href="<?= $e($base_url ?? '/') ?>clients/create"><?= $e($tr('users.new', 'Nouvel utilisateur')) ?></a>
    </div>
</div>
<?php if (!empty($flash)): ?>
    <div class="notice <?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>"><?= $e($flash['message'] ?? '') ?></div>
<?php endif; ?>
<section class="card">
    <form class="filters" method="get" action="<?= $e($base_url ?? '/') ?>clients">
        <div class="filter-field search">
            <label for="q">Recherche</label>
            <input id="q" name="q" value="<?= $e($filters['q'] ?? '') ?>" placeholder="Nom, téléphone, CIN ou adresse">
        </div>
        <div class="filter-field">
            <label for="status">Statut</label>
            <select id="status" name="status">
                <?php foreach (['active' => 'Actifs', 'deleted' => 'Supprimés', 'all' => 'Tous'] as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= ($filters['status'] ?? 'active') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="per_page">Par page</label>
            <select id="per_page" name="per_page">
                <?php foreach ([5, 10, 20, 50] as $amount): ?>
                    <option value="<?= $amount ?>" <?= (int) ($filters['per_page'] ?? 10) === $amount ? 'selected' : '' ?>><?= $amount ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Filtrer</button>
    </form>
</section>
<section class="card">
    <?php if ($items === []): ?>
        <p class="empty">Aucun client ne correspond à la recherche.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nom</th><th>Catégorie / Rôle</th><th>Téléphone</th><th>CIN / Identifiant</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $customer): ?>
                    <?php
                    $roleLabel = 'client';
                    if (isset($customer['user_role']) && $customer['user_role'] !== null && $customer['user_role'] !== '') {
                        $roleLabel = (string) $customer['user_role'];
                    }
                    ?>
                    <tr>
                        <td><a href="<?= $e($base_url ?? '/') ?>clients/<?= (int) $customer['id'] ?>"><strong><?= $e($customer['full_name']) ?></strong></a></td>
                        <td><span class="badge"><?= $e($roleLabel) ?></span></td>
                        <td><?= $e($customer['phone'] ?? '—') ?></td>
                        <td><?= $e($customer['cin_or_id'] ?? '—') ?></td>
                        <td>
                            <?php if ((int) $customer['is_deleted'] === 1): ?>
                                <span class="badge danger">Supprimé</span>
                            <?php else: ?>
                                <span class="badge success">Actif</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="<?= $e($base_url ?? '/') ?>clients/<?= (int) $customer['id'] ?>">Détail</a>
                            <?php if ((int) $customer['is_deleted'] !== 1): ?>
                                <a href="<?= $e($base_url ?? '/') ?>clients/<?= (int) $customer['id'] ?>/edit">Modifier</a>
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
            'status' => $filters['status'] ?? 'active',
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
<?php include __DIR__ . '/../footer.php'; ?>
