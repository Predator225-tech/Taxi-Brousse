<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customers;
use App\Utils\AuditLogger;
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
                       ol.quantity, ol.seat_number, s.nom AS status_voiture_nom
                FROM orders o
                INNER JOIN customers c ON c.id = o.customer_id
                LEFT JOIN order_lines ol ON ol.order_id = o.id
                LEFT JOIN products p ON p.id = ol.product_id
                LEFT JOIN status_voiture s ON s.id = ol.status_voiture_id
                WHERE o.deleted_at IS NULL';

        $params = [];
        $query = $this->app->request()->query;
        $statusFilter = isset($query['status']) ? trim((string) $query['status']) : '';
        if (in_array($statusFilter, ['en_attente', 'confirmee', 'embarquee', 'annulee'], true)) {
            $sql .= ' AND o.status = :status_filter';
            $params[':status_filter'] = $statusFilter;
        }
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

        public function show($id): void
    {
        $orderId = (int) $id;
        $order = $this->findOrderById($orderId);
        if (!$order) {
            $this->app->halt(404, 'Réservation introuvable.');
            return;
        }

        if (!$this->canAccessOrder($order)) {
            $this->app->halt(403, 'Accès interdit : vous ne pouvez consulter que vos propres réservations.');
            return;
        }

        $stmtLines = $this->db->prepare(
            'SELECT ol.id, ol.quantity, ol.seat_number, ol.unit_price, ol.line_total,
                    p.name AS trajet_name, s.nom AS status_voiture_nom
             FROM order_lines ol
             INNER JOIN products p ON p.id = ol.product_id
             LEFT JOIN status_voiture s ON s.id = ol.status_voiture_id
             WHERE ol.order_id = :order_id
             ORDER BY ol.id ASC'
        );
        $stmtLines->execute([':order_id' => $orderId]);
        $lines = $stmtLines->fetchAll(PDO::FETCH_ASSOC);

        $trajets = $this->db->query(
            'SELECT p.id, p.name, p.available_seats, t.status_voiture_id, s.nom AS status_voiture_nom, t.prix
             FROM products p
             INNER JOIN tarifs_trajet t ON t.product_id = p.id
             INNER JOIN status_voiture s ON s.id = t.status_voiture_id
             WHERE p.is_active = 1 AND p.available_seats > 0
             ORDER BY p.name ASC, s.id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $stmtHistory = $this->db->prepare(
            'SELECT h.old_status, h.new_status, h.created_at, u.full_name AS user_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = :order_id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmtHistory->execute([':order_id' => $orderId]);
        $statusHistory = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('reservations/show', [
            'order' => $order,
            'lines' => $lines,
            'trajets' => $trajets,
            'statusHistory' => $statusHistory,
            'allowedNextStatuses' => $this->allowedNextStatuses((string) $order['status']),
        ]);
    }

    public function addLine($id): void
    {
        $orderId = (int) $id;
        $order = $this->findOrderById($orderId);
        if (!$order) {
            $this->app->halt(404, 'Réservation introuvable.');
            return;
        }

        if (!$this->canAccessOrder($order)) {
            $this->app->halt(403, 'Accès interdit : vous ne pouvez modifier que vos propres réservations.');
            return;
        }

        if ($order['status'] !== 'en_attente') {
            $this->app->redirect('/reservations/' . $orderId);
            return;
        }

        $data = $this->app->request()->data;
        $pair = isset($data['trajet_tarif']) ? (string) $data['trajet_tarif'] : '';
        $quantity = isset($data['quantity']) ? (int) $data['quantity'] : 1;
        $seatNumber = isset($data['seat_number']) ? trim((string) $data['seat_number']) : '';

        $parts = explode(':', $pair);
        if (count($parts) !== 2 || $quantity <= 0) {
            $this->app->redirect('/reservations/' . $orderId);
            return;
        }
        $productId = (int) $parts[0];
        $statusVoitureId = (int) $parts[1];

        $stmtTarif = $this->db->prepare(
            'SELECT p.available_seats, t.prix
             FROM products p
             INNER JOIN tarifs_trajet t ON t.product_id = p.id
             WHERE p.id = :pid AND t.status_voiture_id = :sid AND p.is_active = 1'
        );
        $stmtTarif->execute([':pid' => $productId, ':sid' => $statusVoitureId]);
        $tarif = $stmtTarif->fetch(PDO::FETCH_ASSOC);

        if (!$tarif || (int) $tarif['available_seats'] < $quantity) {
            $this->app->redirect('/reservations/' . $orderId);
            return;
        }

        $unitPrice = (int) $tarif['prix'];
        $lineTotal = $unitPrice * $quantity;

        $this->db->beginTransaction();
        try {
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
                ':line_total' => $lineTotal,
            ]);

            $this->db->prepare('UPDATE products SET available_seats = available_seats - :qty WHERE id = :pid')
                ->execute([':qty' => $quantity, ':pid' => $productId]);

            // Recalcul automatique du total de la commande
            $this->db->prepare(
                'UPDATE orders SET total_amount = (SELECT COALESCE(SUM(line_total), 0) FROM order_lines WHERE order_id = :oid) WHERE id = :oid2'
            )->execute([':oid' => $orderId, ':oid2' => $orderId]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        $this->app->redirect('/reservations/' . $orderId);
    }

    public function updateStatus($id): void
    {
        $orderId = (int) $id;
        $order = $this->findOrderById($orderId);
        if (!$order) {
            $this->app->halt(404, 'Réservation introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $newStatus = isset($data['status']) ? trim((string) $data['status']) : '';
        $oldStatus = (string) $order['status'];
        $allowedNext = $this->allowedNextStatuses($oldStatus);

        if (!in_array($newStatus, $allowedNext, true)) {
            $this->app->halt(400, 'Transition de statut non autorisée : ' . $oldStatus . ' → ' . $newStatus);
            return;
        }

        $authUser = $this->session->get('user');
        $actorId = is_array($authUser) && isset($authUser['id']) ? (int) $authUser['id'] : null;

        $this->db->beginTransaction();
        try {
            // Si on annule une commande non annulée, on libère les places dans products
            if ($newStatus === 'annulee' && $oldStatus !== 'annulee') {
                $stmtLines = $this->db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = :oid');
                $stmtLines->execute([':oid' => $orderId]);
                foreach ($stmtLines->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    $this->db->prepare('UPDATE products SET available_seats = available_seats + :qty WHERE id = :pid')
                        ->execute([':qty' => (int) $line['quantity'], ':pid' => (int) $line['product_id']]);
                }
            }

            $this->db->prepare('UPDATE orders SET status = :status WHERE id = :id')
                ->execute([':status' => $newStatus, ':id' => $orderId]);

            // Historique des changements de statut
            $this->db->prepare(
                'INSERT INTO order_status_history (order_id, old_status, new_status, user_id)
                 VALUES (:oid, :old_status, :new_status, :uid)'
            )->execute([
                ':oid' => $orderId,
                ':old_status' => $oldStatus,
                ':new_status' => $newStatus,
                ':uid' => $actorId,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        AuditLogger::log($this->db, $actorId, 'order_status_change', 'order', $orderId, 'Statut : ' . $oldStatus . ' → ' . $newStatus);
        $this->app->redirect('/reservations/' . $orderId);
    }

    public function softDelete($id): void
    {
        $orderId = (int) $id;
        $order = $this->findOrderById($orderId);
        if (!$order) {
            $this->app->halt(404, 'Réservation introuvable.');
            return;
        }

        $this->db->beginTransaction();
        try {
            // Libérer les places si la commande n'était pas déjà annulée
            if ($order['status'] !== 'annulee') {
                $stmtLines = $this->db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = :oid');
                $stmtLines->execute([':oid' => $orderId]);
                foreach ($stmtLines->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    $this->db->prepare('UPDATE products SET available_seats = available_seats + :qty WHERE id = :pid')
                        ->execute([':qty' => (int) $line['quantity'], ':pid' => (int) $line['product_id']]);
                }
            }

            // Suppression logique : on remplit deleted_at au lieu d'effacer la ligne
            $this->db->prepare("UPDATE orders SET deleted_at = datetime('now') WHERE id = :id")
                ->execute([':id' => $orderId]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        $authUser = $this->session->get('user');
        $actorId = is_array($authUser) && isset($authUser['id']) ? (int) $authUser['id'] : null;
        AuditLogger::log($this->db, $actorId, 'order_soft_delete', 'order', $orderId, 'Suppression logique de la réservation #' . $orderId);

        $this->app->redirect('/reservations');
    }

    public function forceDelete($id): void
    {
        $orderId = (int) $id;
        $stmtOrder = $this->db->prepare('SELECT id, status, deleted_at FROM orders WHERE id = :id');
        $stmtOrder->execute([':id' => $orderId]);
        $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            $this->app->halt(404, 'Réservation introuvable.');
            return;
        }

        $this->db->beginTransaction();
        try {
            // Libérer les places si la commande était encore active
            if ($order['status'] !== 'annulee' && $order['deleted_at'] === null) {
                $stmtLines = $this->db->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = :oid');
                $stmtLines->execute([':oid' => $orderId]);
                foreach ($stmtLines->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    $this->db->prepare('UPDATE products SET available_seats = available_seats + :qty WHERE id = :pid')
                        ->execute([':qty' => (int) $line['quantity'], ':pid' => (int) $line['product_id']]);
                }
            }

            // Suppression définitive (order_lines est supprimé par ON DELETE CASCADE)
            $this->db->prepare('DELETE FROM orders WHERE id = :id')
                ->execute([':id' => $orderId]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        $authUser = $this->session->get('user');
        $actorId = is_array($authUser) && isset($authUser['id']) ? (int) $authUser['id'] : null;
        AuditLogger::log($this->db, $actorId, 'order_force_delete', 'order', $orderId, 'Suppression définitive de la réservation #' . $orderId);

        $this->app->redirect('/reservations');
    }

    public function createForm(): void
    {
        if (!$this->requireVerifiedEmail()) {
            return;
        }
        $query = $this->app->request()->query;
        $selectedTrajetId = 0;
        if (isset($query['trajet_id'])) {
            $selectedTrajetId = (int) $query['trajet_id'];
        }

        $selectedStatusId = isset($query['status_voiture_id']) ? (int) $query['status_voiture_id'] : 0;
        $this->renderCreateForm($selectedTrajetId, '', $selectedStatusId);
    }

    public function selectSeats(): void
    {
        if (!$this->requireVerifiedEmail()) {
            return;
        }
        $data = $this->app->request()->data;

        $customerName = '';
        $customerPhone = '';
        $customerCin = '';
        $productId = 0;
        $statusVoitureId = 0;
        $quantity = 1;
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
        if (isset($data['status_voiture_id'])) {
            $statusVoitureId = (int) $data['status_voiture_id'];
        }
        if (isset($data['quantity'])) {
            $quantity = (int) $data['quantity'];
        }
        if (isset($data['notes'])) {
            $notes = trim((string) $data['notes']);
        }

        if ($customerName === '' || $productId <= 0 || $statusVoitureId <= 0 || $quantity <= 0) {
            $this->renderCreateForm($productId, 'Veuillez saisir le voyageur, le trajet, la catégorie de voiture et au moins 1 place.', $statusVoitureId);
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
            'SELECT p.id, p.name, t.prix AS unit_price, p.available_seats, s.nom AS status_voiture_nom
             FROM products p
             INNER JOIN tarifs_trajet t ON t.product_id = p.id
             INNER JOIN status_voiture s ON s.id = t.status_voiture_id
             WHERE p.id = :id AND t.status_voiture_id = :status_voiture_id AND p.is_active = 1'
        );
        $stmtTrajet->execute([
            ':id' => $productId,
            ':status_voiture_id' => $statusVoitureId,
        ]);
        $trajet = $stmtTrajet->fetch(PDO::FETCH_ASSOC);

        if (!$trajet) {
            $this->renderCreateForm($productId, 'Trajet inactif ou tarif indisponible pour cette catégorie de voiture.', $statusVoitureId);
            return;
        }

        if ((int) $trajet['available_seats'] < $quantity) {
            $this->renderCreateForm($productId, 'Pas assez de places disponibles pour ce trajet.', $statusVoitureId);
            return;
        }

        $creneaux = $this->findAvailableSlots($statusVoitureId);
        $takenSeats = $this->findTakenSeats($productId);

        $this->app->render('reservations/select_seats', [
            'trajet' => $trajet,
            'creneaux' => $creneaux,
            'takenSeats' => $takenSeats,
            'idempotencyKey' => bin2hex(random_bytes(16)),
            'booking' => [
                'product_id' => $productId,
                'status_voiture_id' => $statusVoitureId,
                'quantity' => $quantity,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_cin' => $customerCin,
                'notes' => $notes,
            ],
        ]);
    }

    public function store(): void
    {
        if (!$this->requireVerifiedEmail()) {
            return;
        }
        $data = $this->app->request()->data;

        $customerName = '';
        $customerPhone = '';
        $customerCin = '';
        $productId = 0;
        $statusVoitureId = 0;
        $quantity = 1;
        $seatNumber = '';
        $notes = '';
        $idempotencyKey = '';

        if (isset($data['idempotency_key'])) {
            $idempotencyKey = trim((string) $data['idempotency_key']);
        }
        if ($idempotencyKey !== '') {
            $stmtDup = $this->db->prepare('SELECT id FROM orders WHERE idempotency_key = :key LIMIT 1');
            $stmtDup->execute([':key' => $idempotencyKey]);
            $existingOrderId = $stmtDup->fetchColumn();
            if ($existingOrderId !== false) {
                $this->app->redirect('/reservations/' . (int) $existingOrderId);
                return;
            }
        }
        $disponibiliteId = 0;

        if (isset($data['disponibilite_voiture_id'])) {
            # code...
            $disponibiliteId = (int) $data['disponibilite_voiture_id'];
        }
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
        if (isset($data['status_voiture_id'])) {
            $statusVoitureId = (int) $data['status_voiture_id'];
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

        if ($customerName === '' || $productId <= 0 || $statusVoitureId <= 0 || $disponibiliteId <= 0 || $quantity <= 0) {
            $this->renderCreateForm($productId, 'Veuillez saisir le voyageur, le trajet, la catégorie de voiture, le créneau  et au moins 1 place.', $statusVoitureId);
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
            $this->renderCreateForm($productId, 'Trajet inactif ou tarif indisponible pour cette catégorie de voiture.', $statusVoitureId);
            return;
        }

        if ((int) $trajet['available_seats'] < $quantity) {
            $this->renderCreateForm($productId, 'Pas assez de places disponibles pour ce trajet.', $statusVoitureId);
            return;
        }

        $stmtSlot = $this->db->prepare(
            'SELECT dv.id, dv.date_heure, v.numero_immatriculation, v.marque, v.modele
             FROM disponibilite_voiture dv
             INNER JOIN voitures v ON v.id = dv.id_voiture
             WHERE dv.id = :id
               AND v.id_statut = :status_voiture_id
               AND dv.disponible = 1'
        );
        $stmtSlot->execute([
            ':id' => $disponibiliteId,
            ':status_voiture_id' => $statusVoitureId,
        ]);
        $slot = $stmtSlot->fetch(PDO::FETCH_ASSOC);

        if (!$slot) {
            $this->renderCreateForm($productId, 'Ce créneau n’est plus disponible pour cette catégorie.', $statusVoitureId);
            return;
        }

        $slotInfo = 'Créneau : ' . $slot['date_heure'] . ' — ' . $slot['marque'] . ' ' . $slot['modele'] . ' (' . $slot['numero_immatriculation'] . ')';
        if ($notes !== '') {
            $notes = $slotInfo . ' | ' . $notes;
        } else {
            $notes = $slotInfo;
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
            // Réutiliser le client existant pour éviter les doublons
            $stmtExisting = $this->db->prepare(
                'SELECT id FROM customers WHERE full_name = :name AND is_deleted = 0 ORDER BY id ASC LIMIT 1'
            );
            $stmtExisting->execute([':name' => $customerName]);
            $existingCustomerId = $stmtExisting->fetchColumn();

            if ($existingCustomerId !== false) {
                $customerId = (int) $existingCustomerId;
            } else {
                $customersModel = new Customers($this->db);
                $customerId = $customersModel->create([
                    'full_name' => $customerName,
                    'phone' => $customerPhone,
                    'cin_or_id' => $customerCin,
                    'address' => null,
                ]);
            }

            $stmtOrder = $this->db->prepare(
                'INSERT INTO orders (customer_id, user_id, status, total_amount, notes, idempotency_key)
                 VALUES (:customer_id, :user_id, :status, :total_amount, :notes, :idempotency_key)'
            );
            $stmtOrder->execute([
                ':customer_id' => $customerId,
                ':user_id' => $userId,
                ':status' => 'en_attente',
                ':total_amount' => $totalAmount,
                ':notes' => $notes !== '' ? $notes : null,
                ':idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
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
            $this->renderCreateForm($productId, 'Erreur lors de la réservation.', $statusVoitureId);
            return;
        }

        $this->app->redirect('/reservations');
    }

    private function renderCreateForm(int $selectedTrajetId, string $error, int $selectedStatusId = 0): void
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
        $creneaux = $this->findAvailableSlots($selectedStatusId);

        $this->app->render('reservations/create', [
            'trajets' => $trajets,
            'selectedTrajetId' => $selectedTrajetId,
            'selectedStatusId' => $selectedStatusId,
            'creneaux'=> $creneaux,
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

        /**
     * @return array<int, string>
     */
    private function findTakenSeats(int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            "SELECT ol.seat_number
             FROM order_lines ol
             INNER JOIN orders o ON o.id = ol.order_id
             WHERE ol.product_id = :pid
               AND ol.seat_number IS NOT NULL
               AND ol.seat_number != ''
               AND o.status != 'annulee'
               AND o.deleted_at IS NULL"
        );
        $stmt->execute([':pid' => $productId]);

        $taken = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $rawSeat) {
            $parts = explode(',', (string) $rawSeat);
            foreach ($parts as $part) {
                $code = trim($part);
                if ($code !== '') {
                    $taken[$code] = $code;
                }
            }
        }

        return array_values($taken);
    }

        /**
     * @return array<int, array<string, mixed>>
     */
    private function findAvailableSlots(int $statusVoitureId): array
    {
        if ($statusVoitureId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT dv.id, dv.date_heure, v.numero_immatriculation, v.marque, v.modele, v.places
             FROM disponibilite_voiture dv
             INNER JOIN voitures v ON v.id = dv.id_voiture
             WHERE v.id_statut = :status_voiture_id
               AND dv.disponible = 1
             ORDER BY dv.date_heure ASC'
        );
        $stmt->execute([':status_voiture_id' => $statusVoitureId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

        private function findOrderById(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT o.id, o.user_id, o.status, o.order_date, o.total_amount, o.notes,
                    c.full_name AS customer_name, c.phone AS customer_phone, c.cin_or_id AS customer_cin
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             WHERE o.id = :id AND o.deleted_at IS NULL'
        );
        $stmt->execute([':id' => $orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    private function canAccessOrder(array $order): bool
    {
        $authUser = $this->session->get('user');
        if (!is_array($authUser)) {
            return false;
        }
        $role = isset($authUser['role']) ? (string) $authUser['role'] : '';
        if (in_array($role, ['gestionnaire', 'administrateur'], true)) {
            return true;
        }
        return isset($authUser['id']) && (int) $authUser['id'] === (int) $order['user_id'];
    }

    /**
     * Transitions de statut autorisées côté serveur.
     *
     * @return array<int, string>
     */
    private function allowedNextStatuses(string $currentStatus): array
    {
        $map = [
            'en_attente' => ['confirmee', 'annulee'],
            'confirmee' => ['embarquee', 'annulee'],
            'embarquee' => [],
            'annulee' => [],
        ];

        return isset($map[$currentStatus]) ? $map[$currentStatus] : [];
    }

    /**
     * Bloque la création de réservation tant que l'adresse e-mail n'est pas vérifiée.
     */
    private function requireVerifiedEmail(): bool
    {
        $authUser = $this->session->get('user');
        if (!is_array($authUser) || !isset($authUser['id'])) {
            $this->app->redirect('/login');
            return false;
        }

        $stmt = $this->db->prepare('SELECT email_verified_at FROM users WHERE id = :id');
        $stmt->execute([':id' => (int) $authUser['id']]);
        $verifiedAt = $stmt->fetchColumn();

        if ($verifiedAt === false || $verifiedAt === null || trim((string) $verifiedAt) === '') {
            $this->session->set('profile_flash', 'Veuillez vérifier votre adresse e-mail avant de réserver un trajet.');
            $this->app->redirect('/profile');
            return false;
        }

        return true;
    }
}

