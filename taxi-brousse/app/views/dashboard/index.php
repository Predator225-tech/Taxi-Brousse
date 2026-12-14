<?php
$pageTitle = 'Tableau de bord — Taxi-Brousse';
include __DIR__ . '/../header.php';

$maxRevenue = 1;
foreach ($dailySeries as $point) {
    if ((int) $point['daily_revenue'] > $maxRevenue) {
        $maxRevenue = (int) $point['daily_revenue'];
    }
}
?>
<div class="toolbar">
    <div>
        <h1><?= $e($tr('dash.title', 'Tableau de bord')) ?></h1>
        <p class="muted"><?= $e($tr('dash.subtitle', 'Indicateurs clés et évolution du chiffre d’affaires (hors réservations annulées).')) ?></p>
    </div>
    <form class="filters" method="get" action="<?= $e($baseUrl) ?>dashboard">
        <div class="filter-field">
            <label for="period"><?= $e($tr('dash.period', 'Période')) ?></label>
            <select id="period" name="period">
                <option value="7" <?= $period === '7' ? 'selected' : '' ?>><?= $e($tr('dash.p7', '7 derniers jours')) ?></option>
                <option value="30" <?= $period === '30' ? 'selected' : '' ?>><?= $e($tr('dash.p30', '30 derniers jours')) ?></option>
                <option value="all" <?= $period === 'all' ? 'selected' : '' ?>><?= $e($tr('dash.pall', 'Tout l’historique')) ?></option>
            </select>
        </div>
        <button type="submit"><?= $e($tr('dash.refresh', 'Actualiser')) ?></button>
    </form>
</div>

<div class="grid-3">
    <section class="card">
        <span class="feature-tag"><?= $e($tr('dash.today', 'Aujourd’hui')) ?></span>
        <h2><?= (int) $ordersToday ?> <?= $e($tr('bookings.count', 'commande(s)')) ?></h2>
        <p class="muted"><?= $e($tr('dash.today_desc', 'Réservations créées aujourd’hui.')) ?></p>
    </section>

    <section class="card">
        <span class="feature-tag"><?= $e($tr('dash.revenue', 'Chiffre d’affaires')) ?></span>
        <h2><?= number_format((float) $revenue, 0, ',', ' ') ?> Ar</h2>
        <p class="muted"><?= (int) $totalOrders ?> <?= $e($tr('bookings.count', 'commande(s)')) ?></p>
    </section>

    <section class="card">
        <span class="feature-tag"><?= $e($tr('dash.pending', 'En attente')) ?></span>
        <h2><?= (int) $pendingOrders ?> <?= $e($tr('bookings.count', 'commande(s)')) ?></h2>
        <p class="muted"><code><?= $e($trVal('en_attente')) ?></code></p>
    </section>
</div>

<?php if (!empty($lowStockTrajets) || (isset($lateOrdersCount) && (int) $lateOrdersCount > 0)): ?>
<section class="card">
    <h2><?= $e($tr('dash.alerts', 'Alertes opérationnelles')) ?></h2>
    <?php if (!empty($lowStockTrajets)): ?>
        <div class="notice error">
            <strong><?= $e($tr('dash.low_stock', 'Stock bas')) ?> (≤ <?= (int) $lowStockThreshold ?> <?= $e($tr('dash.seats_left', 'places restantes')) ?>) :</strong>
            <?= count($lowStockTrajets) ?> <?= $e($tr('dash.almost_full', 'trajet(s) actif(s) presque complet(s)')) ?> —
            <a href="<?= $e($baseUrl) ?>trajets?status=active&sort=available_seats&dir=ASC"><strong><?= $e($tr('dash.see_trips', 'Voir les trajets concernés')) ?></strong></a>
        </div>
    <?php endif; ?>
    <?php if (isset($lateOrdersCount) && (int) $lateOrdersCount > 0): ?>
        <div class="notice error">
            <strong><?= $e($tr('dash.late_orders', 'Commandes en retard')) ?> :</strong>
            <?= (int) $lateOrdersCount ?> <?= $e($tr('dash.late_orders_desc', 'réservation(s) en attente depuis plus de 24 heures')) ?> —
            <a href="<?= $e($baseUrl) ?>reservations?status=en_attente"><strong><?= $e($tr('dash.see_pending', 'Voir les réservations en attente')) ?></strong></a>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="card">
    <h2><?= $e($tr('dash.chart_title', 'Évolution du chiffre d’affaires par jour')) ?></h2>
    <?php if (empty($dailySeries)): ?>
        <p class="empty"><?= $e($tr('dash.chart_empty', 'Aucune réservation enregistrée sur cette période.')) ?></p>
    <?php else: ?>
        <?php
        $count = count($dailySeries);
        $barWidth = 56;
        $gap = 24;
        $chartWidth = max(480, $count * ($barWidth + $gap) + 40);
        $chartHeight = 220;
        $plotHeight = 150;
        ?>
        <div class="table-wrap">
            <svg width="<?= $chartWidth ?>" height="<?= $chartHeight ?>" viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" role="img" aria-label="Graphique du chiffre d'affaires par jour">
                <line x1="20" y1="<?= $plotHeight + 25 ?>" x2="<?= $chartWidth - 20 ?>" y2="<?= $plotHeight + 25 ?>" stroke="#dce3ed" stroke-width="2" />
                <?php foreach ($dailySeries as $idx => $point): ?>
                    <?php
                    $val = (int) $point['daily_revenue'];
                    $barH = (int) round(($val / $maxRevenue) * $plotHeight);
                    $x = 24 + $idx * ($barWidth + $gap);
                    $y = ($plotHeight + 25) - $barH;
                    ?>
                    <rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $barWidth ?>" height="<?= max(2, $barH) ?>" rx="6" fill="#1457c5" />
                    <text x="<?= $x + ($barWidth / 2) ?>" y="<?= max(14, $y - 6) ?>" text-anchor="middle" font-size="11" fill="#10233f">
                        <?= number_format((float) $val, 0, ',', ' ') ?>
                    </text>
                    <text x="<?= $x + ($barWidth / 2) ?>" y="<?= $plotHeight + 44 ?>" text-anchor="middle" font-size="11" fill="#52627a">
                        <?= $e(substr((string) $point['day'], 5)) ?>
                    </text>
                <?php endforeach; ?>
            </svg>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../footer.php'; ?>