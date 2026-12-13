<?php
$pageTitle = 'Corbeille — Taxi-Brousse';
include __DIR__ . '/../header.php';
$isAdmin = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && $authUser['role'] === 'administrateur';
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
    <span>Corbeille</span>
</nav>

<div class="toolbar">
    <div>
        <h1><?= $e($tr('trash.title', 'Corbeille & restauration')) ?></h1>
        <p class="muted"><?= $e($tr('trash.sub', 'Éléments supprimés logiquement. La suppression définitive est réservée à l’administrateur.')) ?></p>
    </div>
</div>

<section class="card">
    <h2>Réservations supprimées (<?= count($deletedOrders) ?>)</h2>
    <?php if (empty($deletedOrders)): ?>
        <p class="empty">Aucune réservation dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client</th>
                        <th>Statut</th>
                        <th>Total</th>
                        <th>Supprimée le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($deletedOrders as $order): ?>
                    <tr>
                        <td>#<?= (int) $order['id'] ?></td>
                        <td><?= $e($order['customer_name']) ?></td>
                        <td><span class="badge"><?= $e($order['status']) ?></span></td>
                        <td><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                        <td><?= $e($order['deleted_at']) ?></td>
                        <td class="actions">
                            <form method="post" action="<?= $e($baseUrl) ?>corbeille/reservations/<?= (int) $order['id'] ?>/restore">
                                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                                <button type="submit" class="button">Restaurer</button>
                            </form>
                            <?php if ($isAdmin): ?>
                                <form method="post" action="<?= $e($baseUrl) ?>admin/reservations/<?= (int) $order['id'] ?>/force-delete">
                                    <button type="submit" class="button danger">Supprimer définitivement</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Clients supprimés (<?= count($deletedCustomers) ?>)</h2>
    <?php if (empty($deletedCustomers)): ?>
        <p class="empty">Aucun client dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Téléphone</th>
                        <th>CIN</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($deletedCustomers as $c): ?>
                    <tr>
                        <td>#<?= (int) $c['id'] ?></td>
                        <td><strong><?= $e($c['full_name']) ?></strong></td>
                        <td><?= !empty($c['phone']) ? $e($c['phone']) : '—' ?></td>
                        <td><?= !empty($c['cin_or_id']) ? $e($c['cin_or_id']) : '—' ?></td>
                        <td>
                            <form method="post" action="<?= $e($baseUrl) ?>corbeille/clients/<?= (int) $c['id'] ?>/restore">
                                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                                <button type="submit" class="button">Restaurer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>

