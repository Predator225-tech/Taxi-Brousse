<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLogger;
use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use PDO;

class TrashController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private CsrfToken $csrf;

    public function __construct(Engine $app, SimplePdo $db, Session $session, CsrfToken $csrf)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        $deletedOrders = $this->db->query(
            'SELECT o.id, o.status, o.order_date, o.total_amount, o.deleted_at,
                    c.full_name AS customer_name
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             WHERE o.deleted_at IS NOT NULL
             ORDER BY o.deleted_at DESC, o.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $deletedCustomers = $this->db->query(
            'SELECT id, full_name, phone, cin_or_id, created_at
             FROM customers
             WHERE is_deleted = 1
             ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('trash/index', [
            'deletedOrders' => $deletedOrders,
            'deletedCustomers' => $deletedCustomers,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    public function restoreOrder($id): void
    {
        $orderId = (int) $id;
        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $stmt = $this->db->prepare('SELECT id, status, deleted_at FROM orders WHERE id = :id');
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order || $order['deleted_at'] === null) {
            $this->app->redirect('/corbeille');
            return;
        }

        $this->db->beginTransaction();
        try {
            // Restaurer la commande uniquement (sans modifier le client ni recréer les places si annulée)
            $this->db->prepare('UPDATE orders SET deleted_at = NULL WHERE id = :id')
                ->execute([':id' => $orderId]);

            if ($order['status'] !== 'annulee') {
                $stmtLines = $this->db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = :oid');
                $stmtLines->execute([':oid' => $orderId]);
                foreach ($stmtLines->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    $this->db->prepare(
                        'UPDATE products SET available_seats = MAX(0, available_seats - :qty) WHERE id = :pid'
                    )->execute([':qty' => (int) $line['quantity'], ':pid' => (int) $line['product_id']]);
                }
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        $actor = $this->session->get('user');
        $actorId = is_array($actor) && isset($actor['id']) ? (int) $actor['id'] : null;
        AuditLogger::log($this->db, $actorId, 'order_restore', 'order', $orderId, 'Restauration de la réservation #' . $orderId);

        $this->app->redirect('/corbeille');
    }

    public function restoreCustomer($id): void
    {
        $customerId = (int) $id;
        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        if ($customerId > 0) {
            $this->db->prepare('UPDATE customers SET is_deleted = 0 WHERE id = :id')
                ->execute([':id' => $customerId]);

            $actor = $this->session->get('user');
            $actorId = is_array($actor) && isset($actor['id']) ? (int) $actor['id'] : null;
            AuditLogger::log($this->db, $actorId, 'customer_restore', 'customer', $customerId, 'Restauration du client #' . $customerId);
        }

        $this->app->redirect('/corbeille');
    }
}

