<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customers;
use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use PDO;
use RuntimeException;

class ReservationsController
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
        $authUser = $this->session->get('user');
        $isManager = is_array($authUser)
            && isset($authUser['role'])
            && in_array($authUser['role'], ['gestionnaire', 'administrateur'], true);

        $sql = 'SELECT o.id, o.status, o.order_date, o.total_amount, o.notes,
                       c.full_name AS customer_name,
                       p.name AS trajet_name, p.departure_city, p.arrival_city, p.departure_at,
                       ol.quantity, ol.seat_number, s.nom AS status_voiture_nom
                FROM orders o
                INNER JOIN customers c ON c.id = o.customer_id
                LEFT JOIN order_lines ol ON ol.order_id = o.id
                LEFT JOIN products p ON p.id = ol.product_id
                LEFT JOIN status_voiture s ON s.id = ol.status_voiture_id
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

        $selectedStatusId = isset($query['status_voiture_id']) ? (int) $query['status_voiture_id'] : 0;
        $this->renderCreateForm($selectedTrajetId, ['status_voiture_id' => $selectedStatusId], []);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        $values = [
            'customer_name' => trim($this->stringValue($data['customer_name'] ?? '')),
            'customer_phone' => trim($this->stringValue($data['customer_phone'] ?? '')),
            'customer_cin' => trim($this->stringValue($data['customer_cin'] ?? '')),
            'product_id' => filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT) !== false
                ? (int) $data['product_id']
                : 0,
            'status_voiture_id' => filter_var($data['status_voiture_id'] ?? null, FILTER_VALIDATE_INT) !== false
                ? (int) $data['status_voiture_id']
                : 0,
            'quantity' => filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT) !== false
                ? (int) $data['quantity']
                : 0,
            'seat_number' => trim($this->stringValue($data['seat_number'] ?? '')),
            'notes' => trim($this->stringValue($data['notes'] ?? '')),
        ];
        $productId = $values['product_id'];
        $statusVoitureId = $values['status_voiture_id'];
        $quantity = $values['quantity'];

        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->app->response()->status(403);
            $this->renderCreateForm($productId, $values, ['global' => 'Le formulaire a expiré. Rechargez la page.']);
            return;
        }

        $errors = $this->validateReservation($values);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderCreateForm($productId, $values, $errors);
            return;
        }

        $customerName = $values['customer_name'];
        $customerPhone = $values['customer_phone'];
        $customerCin = $values['customer_cin'];
        $seatNumber = $values['seat_number'];
        $notes = $values['notes'];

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
            'SELECT p.id, t.prix AS unit_price, p.available_seats
             FROM products p
             INNER JOIN tarifs_trajet t ON t.product_id = p.id
             WHERE p.id = :id AND t.status_voiture_id = :status_voiture_id AND p.is_active = 1'
        );
        $stmtTrajet->execute([
            ':id' => $productId,
            ':status_voiture_id' => $statusVoitureId,
        ]);
        $trajet = $stmtTrajet->fetch(PDO::FETCH_ASSOC);

        if (!$trajet) {
            $this->app->response()->status(422);
            $this->renderCreateForm($productId, $values, [
                'status_voiture_id' => 'Le trajet est inactif ou le tarif choisi est indisponible.',
            ]);
            return;
        }

        if ((int) $trajet['available_seats'] < $quantity) {
            $this->app->response()->status(422);
            $this->renderCreateForm($productId, $values, [
                'quantity' => 'Le nombre de places dépasse les disponibilités de ce trajet.',
            ]);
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
                'INSERT INTO order_lines (order_id, product_id, status_voiture_id, seat_number, quantity, unit_price, line_total)
                 VALUES (:order_id, :product_id, :status_voiture_id, :seat_number, :quantity, :unit_price, :line_total)'
            );
            $stmtLine->execute([
                ':order_id' => $orderId,
                ':product_id' => $productId,
                ':status_voiture_id' => $statusVoitureId,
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
            $this->app->response()->status(500);
            $this->renderCreateForm($productId, $values, [
                'global' => 'Erreur lors de la réservation. Vos saisies ont été conservées.',
            ]);
            return;
        }

        $this->app->redirect('/reservations');
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function renderCreateForm(int $selectedTrajetId, array $values, array $errors): void
    {
        $trajetsStmt = $this->db->query(
            'SELECT p.id, p.name, p.departure_city, p.arrival_city, p.departure_at,
                    COALESCE(
                        (SELECT MIN(t.prix) FROM tarifs_trajet t WHERE t.product_id = p.id),
                        p.unit_price
                    ) AS unit_price,
                    p.available_seats
             FROM products p
             WHERE p.is_active = 1 AND p.available_seats > 0
             ORDER BY p.departure_at ASC, p.id ASC'
        );
        if ($trajetsStmt === false) {
            throw new RuntimeException('Failed to retrieve available trips.');
        }
        $trajets = $trajetsStmt->fetchAll(PDO::FETCH_ASSOC);
        $selectedTripIsAvailable = false;
        foreach ($trajets as $trajet) {
            if ((int) $trajet['id'] === $selectedTrajetId) {
                $selectedTripIsAvailable = true;
                break;
            }
        }
        if ($selectedTrajetId > 0 && !$selectedTripIsAvailable) {
            $errors['product_id'] = 'Veuillez choisir un trajet disponible.';
        }

        foreach ($trajets as &$trajet) {
            $tariffStmt = $this->db->prepare(
                'SELECT t.status_voiture_id, s.nom AS status_voiture_nom, t.prix
                 FROM tarifs_trajet t
                 INNER JOIN status_voiture s ON s.id = t.status_voiture_id
                 WHERE t.product_id = :product_id
                 ORDER BY s.id ASC'
            );
            $tariffStmt->execute([':product_id' => (int) $trajet['id']]);
            $trajet['tarifs'] = $tariffStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($trajet);

        $customerInfo = $this->findLoggedInCustomerInfo();
        $seatSuggestions = $this->buildSeatSuggestions($selectedTrajetId, $trajets);

        $values['product_id'] = $selectedTrajetId;
        $this->app->render('reservations/create', [
            'trajets' => $trajets,
            'selectedTrajetId' => $selectedTrajetId,
            'selectedStatusId' => (int) ($values['status_voiture_id'] ?? 0),
            'formValues' => $values,
            'errors' => $errors,
            'defaultPhone' => $customerInfo['phone'],
            'defaultCin' => $customerInfo['cin_or_id'],
            'seatSuggestions' => $seatSuggestions,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, string>
     */
    private function validateReservation(array $values): array
    {
        $errors = [];
        if ($values['customer_name'] === '') {
            $errors['customer_name'] = 'Le nom du voyageur est obligatoire.';
        } elseif (strlen($values['customer_name']) > 150) {
            $errors['customer_name'] = 'Le nom du voyageur ne peut pas dépasser 150 caractères.';
        }
        if ($values['product_id'] <= 0) {
            $errors['product_id'] = 'Veuillez choisir un trajet.';
        }
        if ($values['status_voiture_id'] <= 0) {
            $errors['status_voiture_id'] = 'Veuillez choisir une catégorie de voiture.';
        }
        if ($values['quantity'] < 1) {
            $errors['quantity'] = 'Le nombre de places doit être un entier supérieur ou égal à 1.';
        }
        foreach ([
            'customer_phone' => ['Téléphone', 32],
            'customer_cin' => ['CIN / Identifiant', 64],
            'seat_number' => ['Numéro de siège', 16],
            'notes' => ['Remarques', 1000],
        ] as $field => [$label, $maximum]) {
            if (strlen($values[$field]) > $maximum) {
                $errors[$field] = $label . ' ne peut pas dépasser ' . $maximum . ' caractères.';
            }
        }

        return $errors;
    }

    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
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

