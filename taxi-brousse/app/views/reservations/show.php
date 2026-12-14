<?php
$pageTitle = 'Réservation #' . (int) $order['id'] . ' — Taxi-Brousse';
include __DIR__ . '/../header.php';
$isManager = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);
$isAdmin = isset($authUser)
    && is_array($authUser)
    && isset($authUser['role'])
    && $authUser['role'] === 'administrateur';
?>
<div class="form-shell">
    <section class="card">
        
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= $e($baseUrl) ?>"><?= $e($tr('common.home', 'Accueil')) ?></a> ›
            <a href="<?= $e($baseUrl) ?>reservations"><?= $e($tr('bookings.title', 'Réservations')) ?></a> ›
            <span><?= $e($tr('bookings.single', 'Réservation')) ?> #<?= (int) $order['id'] ?></span>
        </nav>

        <div class="toolbar">
            <div>
                <h1><?= $e($tr('bookings.single', 'Réservation')) ?> #<?= (int) $order['id'] ?></h1>
                <p class="muted"><?= $e($tr('bookings.col_date', 'Date')) ?> : <?= $e($order['order_date']) ?></p>
            </div>
            <span class="badge <?= $order['status'] === 'annulee' ? 'danger' : 'success' ?>"><?= $e($trVal($order['status'])) ?></span>
        </div>

        <dl>
            <dt><?= $e($tr('bookings.col_client', 'Client')) ?></dt><dd><?= $e($order['customer_name']) ?></dd>
            <dt><?= $e($tr('bookings.phone', 'Téléphone')) ?></dt><dd><?= !empty($order['customer_phone']) ? $e($order['customer_phone']) : '—' ?></dd>
            <dt><?= $e($tr('bookings.cin', 'CIN')) ?></dt><dd><?= !empty($order['customer_cin']) ? $e($order['customer_cin']) : '—' ?></dd>
            <dt><?= $e($tr('bookings.col_total', 'Total')) ?></dt><dd><strong><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</strong></dd>
            <dt><?= $e($tr('bookings.notes', 'Notes')) ?></dt><dd><?= !empty($order['notes']) ? $e($order['notes']) : '—' ?></dd>
        </dl>

        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('bookings.lines_title', 'Lignes de la réservation')) ?></p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?= $e($tr('bookings.col_trip', 'Trajet')) ?></th>
                            <th><?= $e($tr('bookings.col_category', 'Catégorie')) ?></th>
                            <th><?= $e($tr('bookings.col_seats', 'Places')) ?></th>
                            <th><?= $e($tr('bookings.col_seat_num', 'Siège')) ?></th>
                            <th><?= $e($tr('bookings.col_unit_price', 'Prix unitaire')) ?></th>
                            <th><?= $e($tr('bookings.col_subtotal', 'Sous-total')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td><?= $e($line['trajet_name']) ?></td>
                            <td><?= !empty($line['status_voiture_nom']) ? $e($trVal($line['status_voiture_nom'])) : '—' ?></td>
                            <td><?= (int) $line['quantity'] ?></td>
                            <td><?= !empty($line['seat_number']) ? $e($line['seat_number']) : '—' ?></td>
                            <td><?= number_format((float) $line['unit_price'], 0, ',', ' ') ?> Ar</td>
                            <td><strong><?= number_format((float) $line['line_total'], 0, ',', ' ') ?> Ar</strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($order['status'] === 'en_attente'): ?>
            <div class="form-section">
                <p class="form-section-title"><?= $e($tr('bookings.add_line_title', 'Ajouter une ligne (autre trajet / place)')) ?></p>
                <form method="post" action="<?= $e($baseUrl) ?>reservations/<?= (int) $order['id'] ?>/lines">
                    <div class="field">
                        <label for="trajet_tarif"><?= $e($tr('bookings.trip_and_cat', 'Trajet et catégorie')) ?></label>
                        <select id="trajet_tarif" name="trajet_tarif" required>
                            <option value=""><?= $e($tr('common.choose', '-- Choisir --')) ?></option>
                            <?php foreach ($trajets as $t): ?>
                                <option value="<?= (int) $t['id'] ?>:<?= (int) $t['status_voiture_id'] ?>">
                                    <?= $e($t['name']) ?> · <?= $e($trVal($t['status_voiture_nom'])) ?> — <?= number_format((float) $t['prix'], 0, ',', ' ') ?> Ar
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="qty"><?= $e($tr('bookings.col_seats', 'Places')) ?></label>
                            <input id="qty" type="number" name="quantity" min="1" value="1" required>
                        </div>
                        <div class="field">
                            <label for="seat"><?= $e($tr('bookings.seat_opt', 'Siège (optionnel)')) ?></label>
                            <input id="seat" type="text" name="seat_number" placeholder="Ex: B2">
                        </div>
                    </div>
                    <button type="submit"><?= $e($tr('bookings.add_line_btn', 'Ajouter cette ligne')) ?></button>
                </form>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <p class="form-section-title"><?= $e($tr('bookings.history_title', 'Historique des changements de statut')) ?></p>
            <?php if (empty($statusHistory)): ?>
                <p class="muted"><?= $e($tr('bookings.history_empty', 'Aucun changement de statut enregistré pour cette réservation.')) ?></p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th><?= $e($tr('bookings.col_date', 'Date')) ?></th>
                                <th><?= $e($tr('bookings.col_old_status', 'Ancien statut')) ?></th>
                                <th><?= $e($tr('bookings.col_new_status', 'Nouveau statut')) ?></th>
                                <th><?= $e($tr('bookings.col_changed_by', 'Modifié par')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($statusHistory as $hist): ?>
                            <tr>
                                <td><?= $e($hist['created_at']) ?></td>
                                <td><span class="badge"><?= $e($trVal($hist['old_status'])) ?></span></td>
                                <td><span class="badge <?= $hist['new_status'] === 'annulee' ? 'danger' : 'success' ?>"><?= $e($trVal($hist['new_status'])) ?></span></td>
                                <td><?= !empty($hist['user_name']) ? $e($hist['user_name']) : $e($tr('common.system', 'Système')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($isManager): ?>
            <div class="form-section">
                <p class="form-section-title"><?= $e($tr('bookings.manage_status', 'Gestion du statut (Gestionnaire / Admin)')) ?></p>
                <?php if (empty($allowedNextStatuses)): ?>
                    <p class="muted"><?= $e($tr('bookings.final_status', 'Statut final')) ?> (<code><?= $e($trVal($order['status'])) ?></code>) : <?= $e($tr('bookings.no_transition', 'aucune autre transition autorisée.')) ?></p>
                <?php else: ?>
                    <form method="post" action="<?= $e($baseUrl) ?>reservations/<?= (int) $order['id'] ?>/status" class="actions">
                        <select name="status" aria-label="<?= $e($tr('bookings.col_new_status', 'Nouveau statut')) ?>">
                            <?php foreach ($allowedNextStatuses as $st): ?>
                                <option value="<?= $e($st) ?>"><?= $e($trVal($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit"><?= $e($tr('bookings.update_status', 'Mettre à jour le statut')) ?></button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="actions">
                <form method="post" action="<?= $e($baseUrl) ?>reservations/<?= (int) $order['id'] ?>/delete">
                    <button type="submit" class="button secondary"><?= $e($tr('bookings.soft_delete', 'Supprimer (logique)')) ?></button>
                </form>
                <?php if ($isAdmin): ?>
                    <form method="post" action="<?= $e($baseUrl) ?>admin/reservations/<?= (int) $order['id'] ?>/force-delete">
                        <button type="submit" class="button danger"><?= $e($tr('bookings.force_delete_admin', 'Supprimer définitivement (Admin)')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>