<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customers;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use PDO;

class ReservationsController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $authUser = $this->session->get('user');
        $isManager = is_array($authUser)
            && isset($authUser['role'])
            && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);

        $sql = 'SELECT o.id, o.status, o.order_date, o.total_amount, o.notes,
                       c.full_name AS customer_name,
                       p.name AS trajet_name, p.departure_city, p.arrival_city, p.departure_at,
                       ol.quantity, ol.seat_number
                FROM orders o
                INNER JOIN customers c ON c.id = o.customer_id
                LEFT JOIN order_lines ol ON ol.order_id = o.id
                LEFT JOIN products p ON p.id = ol.product_id
                WHERE o.deleted_at IS NULL';

        $params = [];
        if (!$isManager && is_array($authUser) && isset($authUser['id'])) {
            $sql .= ' AND o.user_id = :user_id';
            $params[':user_id'] = (int) $authUser['id'];
        }
        $sql .= ' ORDER BY o.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('reservations/index', [
            'reservations' => $reservations,
        ]);
    }

    public function createForm(): void
    {
        $query = $this->app->request()->query;
        $selectedTrajetId = 0;
        if (isset($query['trajet_id'])) {
            $selectedTrajetId = (int) $query['trajet_id'];
        }

        $this->renderCreateForm($selectedTrajetId, '');
    }

    public function store(): void
    {
        $data = $this->app->request()->data;

        $customerName = '';
        $customerPhone = '';
        $customerCin = '';
        $productId = 0;
        $quantity = 1;
        $seatNumber = '';
        $notes = '';

        if (isset($data['customer_name'])) {
            $customerName = trim((string) $data['customer_name']);
        }
        if (isset($data['customer_phone'])) {
            $customerPhone = trim((string) $data['customer_phone']);
        }
        if (isset($data['customer_cin'])) {
            $customerCin = trim((string) $data['customer_cin']);
        }
        if (isset($data['product_id'])) {
            $productId = (int) $data['product_id'];
        }
        if (isset($data['quantity'])) {
            $quantity = (int) $data['quantity'];
        }
        if (isset($data['seat_number'])) {
            $seatNumber = trim((string) $data['seat_number']);
        }
        if (isset($data['notes'])) {
            $notes = trim((string) $data['notes']);
        }

        if ($customerName === '' || $productId <= 0 || $quantity <= 0) {
            $this->renderCreateForm($productId, 'Veuillez saisir le nom du voyageur, un trajet et au moins 1 place.');
            return;
        }

        if ($customerPhone === '' || $customerCin === '') {
            $fallback = $this->findLoggedInCustomerInfo();
            if ($customerPhone === '') {
                $customerPhone = $fallback['phone'];
            }
            if ($customerCin === '') {
                $customerCin = $fallback['cin_or_id'];
            }
        }

        $stmtTrajet = $this->db->prepare(
            'SELECT id, unit_price, available_seats FROM products WHERE id = :id AND is_active = 1'
        );
        $stmtTrajet->execute([':id' => $productId]);
        $trajet = $stmtTrajet->fetch(PDO::FETCH_ASSOC);

        if (!$trajet) {
            $this->renderCreateForm($productId, 'Trajet introuvable ou inactif.');
            return;
        }

        if ((int) $trajet['available_seats'] < $quantity) {
            $this->renderCreateForm($productId, 'Pas assez de places disponibles pour ce trajet.');
            return;
        }

        $authUser = $this->session->get('user');
        $userId = 0;
        if (is_array($authUser) && isset($authUser['id'])) {
            $userId = (int) $authUser['id'];
        }

        $unitPrice = (int) $trajet['unit_price'];
        $totalAmount = $unitPrice * $quantity;

        $this->db->beginTransaction();
        try {
            $customersModel = new Customers($this->db);
            $customerId = $customersModel->create([
                'full_name' => $customerName,
                'phone' => $customerPhone,
                'cin_or_id' => $customerCin,
                'address' => null,
            ]);

            $stmtOrder = $this->db->prepare(
                'INSERT INTO orders (customer_id, user_id, status, total_amount, notes)
                 VALUES (:customer_id, :user_id, :status, :total_amount, :notes)'
            );
            $stmtOrder->execute([
                ':customer_id' => $customerId,
                ':user_id' => $userId,
                ':status' => 'confirmee',
                ':total_amount' => $totalAmount,
                ':notes' => $notes !== '' ? $notes : null,
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $stmtLine = $this->db->prepare(
                'INSERT INTO order_lines (order_id, product_id, seat_number, quantity, unit_price, line_total)
                 VALUES (:order_id, :product_id, :seat_number, :quantity, :unit_price, :line_total)'
            );
            $stmtLine->execute([
                ':order_id' => $orderId,
                ':product_id' => $productId,
                ':seat_number' => $seatNumber !== '' ? $seatNumber : null,
                ':quantity' => $quantity,
                ':unit_price' => $unitPrice,
                ':line_total' => $totalAmount,
            ]);

            $stmtSeats = $this->db->prepare(
                'UPDATE products SET available_seats = available_seats - :qty WHERE id = :id'
            );
            $stmtSeats->execute([
                ':qty' => $quantity,
                ':id' => $productId,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->renderCreateForm($productId, 'Erreur lors de la réservation.');
            return;
        }

        $this->app->redirect('/reservations');
    }

    private function renderCreateForm(int $selectedTrajetId, string $error): void
    {
        $trajets = $this->db->query(
            'SELECT id, name, departure_city, arrival_city, departure_at, unit_price, available_seats
             FROM products
             WHERE is_active = 1 AND available_seats > 0
             ORDER BY departure_at ASC, id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $customerInfo = $this->findLoggedInCustomerInfo();
        $seatSuggestions = $this->buildSeatSuggestions($selectedTrajetId, $trajets);

        $this->app->render('reservations/create', [
            'trajets' => $trajets,
            'selectedTrajetId' => $selectedTrajetId,
            'defaultPhone' => $customerInfo['phone'],
            'defaultCin' => $customerInfo['cin_or_id'],
            'seatSuggestions' => $seatSuggestions,
            'error' => $error,
        ]);
    }

    /**
     * @return array{phone: string, cin_or_id: string}
     */
    private function findLoggedInCustomerInfo(): array
    {
        $result = ['phone' => '', 'cin_or_id' => ''];
        $authUser = $this->session->get('user');
        if (!is_array($authUser) || !isset($authUser['full_name'])) {
            return $result;
        }

        $stmt = $this->db->prepare(
            'SELECT phone, cin_or_id FROM customers
             WHERE full_name = :name AND is_deleted = 0
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':name' => (string) $authUser['full_name']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            if (isset($row['phone']) && $row['phone'] !== null) {
                $result['phone'] = (string) $row['phone'];
            }
            if (isset($row['cin_or_id']) && $row['cin_or_id'] !== null) {
                $result['cin_or_id'] = (string) $row['cin_or_id'];
            }
        }

        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $trajets
     * @return array<int, string>
     */
    private function buildSeatSuggestions(int $selectedTrajetId, array $trajets): array
    {
        $taken = [];
        $maxSeats = 16;

        if ($selectedTrajetId > 0) {
            foreach ($trajets as $t) {
                if ((int) $t['id'] === $selectedTrajetId) {
                    $maxSeats = max(1, (int) $t['available_seats']);
                    break;
                }
            }

            $stmt = $this->db->prepare(
                "SELECT ol.seat_number
                 FROM order_lines ol
                 INNER JOIN orders o ON o.id = ol.order_id
                 WHERE ol.product_id = :pid
                   AND ol.seat_number IS NOT NULL
                   AND o.status != 'annulee'
                   AND o.deleted_at IS NULL"
            );
            $stmt->execute([':pid' => $selectedTrajetId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $seat) {
                $taken[(string) $seat] = true;
            }
        }

        $suggestions = [];
        $rows = ['A', 'B', 'C', 'D', 'E'];
        foreach ($rows as $rowLetter) {
            for ($num = 1; $num <= 4; $num++) {
                $code = $rowLetter . $num;
                if (!isset($taken[$code])) {
                    $suggestions[] = $code;
                    if (count($suggestions) >= $maxSeats) {
                        return $suggestions;
                    }
                }
            }
        }

        return $suggestions;
    }
}

