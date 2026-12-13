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
        
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= $e($baseUrl) ?>">Accueil</a> ›
            <a href="<?= $e($baseUrl) ?>reservations">Réservations</a> ›
            <span>Réservation #<?= (int) $order['id'] ?></span>
        </nav>

        <div class="toolbar">
            <div>
                <h1>Réservation #<?= (int) $order['id'] ?></h1>
                <p class="muted">Date : <?= $e($order['order_date']) ?></p>
            </div>
            <span class="badge <?= $order['status'] === 'annulee' ? 'danger' : 'success' ?>"><?= $e($order['status']) ?></span>
        </div>

        <dl>
            <dt>Client</dt><dd><?= $e($order['customer_name']) ?></dd>
            <dt>Téléphone</dt><dd><?= !empty($order['customer_phone']) ? $e($order['customer_phone']) : '—' ?></dd>
            <dt>CIN</dt><dd><?= !empty($order['customer_cin']) ? $e($order['customer_cin']) : '—' ?></dd>
            <dt>Total</dt><dd><strong><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</strong></dd>
            <dt>Notes</dt><dd><?= !empty($order['notes']) ? $e($order['notes']) : '—' ?></dd>
        </dl>

        <div class="form-section">
            <p class="form-section-title">Lignes de la réservation</p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Trajet</th><th>Catégorie</th><th>Places</th><th>Siège</th><th>Prix unitaire</th><th>Sous-total</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td><?= $e($line['trajet_name']) ?></td>
                            <td><?= !empty($line['status_voiture_nom']) ? $e($line['status_voiture_nom']) : '—' ?></td>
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
                <p class="form-section-title">Ajouter une ligne (autre trajet / place)</p>
                <form method="post" action="<?= $e($baseUrl) ?>reservations/<?= (int) $order['id'] ?>/lines">
                    <div class="field">
                        <label for="trajet_tarif">Trajet et catégorie</label>
                        <select id="trajet_tarif" name="trajet_tarif" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($trajets as $t): ?>
                                <option value="<?= (int) $t['id'] ?>:<?= (int) $t['status_voiture_id'] ?>">
                                    <?= $e($t['name']) ?> · <?= $e($t['status_voiture_nom']) ?> — <?= number_format((float) $t['prix'], 0, ',', ' ') ?> Ar
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="qty">Places</label>
                            <input id="qty" type="number" name="quantity" min="1" value="1" required>
                        </div>
                        <div class="field">
                            <label for="seat">Siège (optionnel)</label>
                            <input id="seat" type="text" name="seat_number" placeholder="Ex: B2">
                        </div>
                    </div>
                    <button type="submit">Ajouter cette ligne</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <p class="form-section-title">Historique des changements de statut</p>
            <?php if (empty($statusHistory)): ?>
                <p class="muted">Aucun changement de statut enregistré pour cette réservation.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Modifié par</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($statusHistory as $hist): ?>
                            <tr>
                                <td><?= $e($hist['created_at']) ?></td>
                                <td><span class="badge"><?= $e($hist['old_status']) ?></span></td>
                                <td><span class="badge <?= $hist['new_status'] === 'annulee' ? 'danger' : 'success' ?>"><?= $e($hist['new_status']) ?></span></td>
                                <td><?= !empty($hist['user_name']) ? $e($hist['user_name']) : 'Système' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($isManager): ?>
            <div class="form-section">
                <p class="form-section-title">Gestion du statut (Gestionnaire / Admin)</p>
                <?php if (empty($allowedNextStatuses)): ?>
                    <p class="muted">Statut final (<code><?= $e($order['status']) ?></code>) : aucune autre transition autorisée.</p>
                <?php else: ?>
                    <form method="post" action="<?= $e($baseUrl) ?>reservations/<?= (int) $order['id'] ?>/status" class="actions">
                        <select name="status" aria-label="Nouveau statut">
                            <?php foreach ($allowedNextStatuses as $st): ?>
                                <option value="<?= $e($st) ?>"><?= $e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Mettre à jour le statut</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="actions">
                <form method="post" action="<?= $e($baseUrl) ?>reservations/<?= (int) $order['id'] ?>/delete">
                    <button type="submit" class="button secondary">Supprimer (logique)</button>
                </form>
                <?php if ($isAdmin): ?>
                    <form method="post" action="<?= $e($baseUrl) ?>admin/reservations/<?= (int) $order['id'] ?>/force-delete">
                        <button type="submit" class="button danger">Supprimer définitivement (Admin)</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/../footer.php'; ?>