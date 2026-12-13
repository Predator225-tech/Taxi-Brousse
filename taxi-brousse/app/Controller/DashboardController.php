<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use PDO;

class DashboardController
{
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $period = '30';
        if (isset($query['period']) && in_array((string) $query['period'], ['7', '30', 'all'], true)) {
            $period = (string) $query['period'];
        }

        $periodWhere = '';
        if ($period === '7') {
            $periodWhere = " AND date(order_date) >= date('now', '-6 days')";
        } elseif ($period === '30') {
            $periodWhere = " AND date(order_date) >= date('now', '-29 days')";
        }

        // 1. Commandes du jour (toujours sur aujourd'hui)
        $ordersToday = (int) $this->db->query(
            "SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND date(order_date) = date('now')"
        )->fetchColumn();

        // 2. Indicateurs sur la période choisie
        $kpiSql = "SELECT
                       COUNT(*) AS total_orders,
                       SUM(CASE WHEN status = 'en_attente' THEN 1 ELSE 0 END) AS pending_orders,
                       COALESCE(SUM(CASE WHEN status != 'annulee' THEN total_amount ELSE 0 END), 0) AS revenue
                   FROM orders
                   WHERE deleted_at IS NULL" . $periodWhere;
        $kpi = $this->db->query($kpiSql)->fetch(PDO::FETCH_ASSOC);

        // 3. Série quotidienne pour le graphique d'évolution du chiffre d'affaires
        $seriesSql = "SELECT
                          date(order_date) AS day,
                          COUNT(*) AS nb_orders,
                          COALESCE(SUM(CASE WHEN status != 'annulee' THEN total_amount ELSE 0 END), 0) AS daily_revenue
                      FROM orders
                      WHERE deleted_at IS NULL" . $periodWhere . "
                      GROUP BY date(order_date)
                      ORDER BY day ASC";
        $dailySeries = $this->db->query($seriesSql)->fetchAll(PDO::FETCH_ASSOC);

        // 4. Alertes calculées côté base de données
        $lowStockThreshold = 5;
        $stmtLowStock = $this->db->prepare(
            'SELECT id, name, available_seats
             FROM products
             WHERE is_active = 1 AND available_seats <= :threshold
             ORDER BY available_seats ASC, name ASC'
        );
        $stmtLowStock->execute([':threshold' => $lowStockThreshold]);
        $lowStockTrajets = $stmtLowStock->fetchAll(PDO::FETCH_ASSOC);

        $lateOrdersCount = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM orders
             WHERE deleted_at IS NULL
               AND status = 'en_attente'
               AND order_date <= datetime('now', '-24 hours')"
        )->fetchColumn();

        $this->app->render('dashboard/index', [
            'period' => $period,
            'ordersToday' => $ordersToday,
            'totalOrders' => isset($kpi['total_orders']) ? (int) $kpi['total_orders'] : 0,
            'pendingOrders' => isset($kpi['pending_orders']) ? (int) $kpi['pending_orders'] : 0,
            'revenue' => isset($kpi['revenue']) ? (int) $kpi['revenue'] : 0,
            'dailySeries' => $dailySeries,
            'lowStockThreshold' => $lowStockThreshold,
            'lowStockTrajets' => $lowStockTrajets,
            'lateOrdersCount' => $lateOrdersCount,
        ]);
    }
}