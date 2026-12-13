<?php

declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;

class Trajets
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Liste des trajets avec recherche, filtre catégorie/statut, tri et pagination.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function paginate(
        string $search = '',
        ?int $categoryId = null,
        ?int $onlyActive = 1,
        ?string $date = null,
        string $sortBy = 'created_at',
        string $sortDir = 'DESC',
        int $page = 1,
        int $perPage = 10
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $allowedSortColumns = [
            'id' => 'p.id',
            'name' => 'p.name',
            'departure_city' => 'p.departure_city',
            'arrival_city' => 'p.arrival_city',
            'departure_at' => 'p.departure_at',
            'unit_price' => 'p.unit_price',
            'available_seats' => 'p.available_seats',
            'category_name' => 'c.name',
            'created_at' => 'p.created_at',
        ];
        $orderColumn = $allowedSortColumns[$sortBy] ?? 'p.created_at';
        $orderDirection = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        $where = [];
        $params = [];

        if ($onlyActive === 0 || $onlyActive === 1) {
            $where[] = 'p.is_active = :is_active';
            $params[':is_active'] = $onlyActive;
        }

        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'p.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        if ($search !== '') {
            $where[] = '(p.name LIKE :search OR p.code LIKE :search OR p.departure_city LIKE :search OR p.arrival_city LIKE :search OR p.vehicle_plate LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        if ($date !== null && $date !== '') {
            # code...
            $where[]='date(p.departure_at)= :departure_date';
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "SELECT COUNT(*)
                     FROM products p
                     LEFT JOIN categories c ON c.id = p.category_id
                     {$whereSql}";
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value, PDO::PARAM_INT);
        }
        if ($search !== '') {
            $countStmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        if ($date !== null && $date !=='') {
          $countStmt->bindValue(':departure_date', $date, PDO::PARAM_STR);  # code...
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.id, p.category_id, c.name AS category_name, p.code, p.name,
                       p.departure_city, p.arrival_city, p.departure_at, p.vehicle_plate,
                       COALESCE(
                           (SELECT MIN(tt.prix) FROM tarifs_trajet tt WHERE tt.product_id = p.id),
                           p.unit_price
                       ) AS unit_price,
                       p.available_seats, p.is_active, p.created_at
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                {$whereSql}
                ORDER BY {$orderColumn} {$orderDirection}, p.id DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        if ($onlyActive === 0 || $onlyActive === 1) {
            $stmt->bindValue(':is_active', $onlyActive, PDO::PARAM_INT);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }
        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        }
        if ($date !== null && $date !=='') {
          $stmt->bindValue(':departure_date', $date, PDO::PARAM_STR);  # code...
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Trouve un trajet par son identifiant avec le nom de sa catégorie.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = 'SELECT p.id, p.category_id, c.name AS category_name, p.code, p.name,
                       p.departure_city, p.arrival_city, p.departure_at, p.vehicle_plate,
                       COALESCE(
                           (SELECT MIN(tt.prix) FROM tarifs_trajet tt WHERE tt.product_id = p.id),
                           p.unit_price
                       ) AS unit_price,
                       p.available_seats, p.is_active, p.created_at
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.id = :id';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $trajet = $stmt->fetch(PDO::FETCH_ASSOC);

        return $trajet !== false ? $trajet : null;
    }

    /**
     * Récupère les catégories disponibles pour les filtres et formulaires.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        $stmt = $this->db->query('SELECT id, name, description FROM categories ORDER BY name ASC');
        if ($stmt === false) {
            throw new RuntimeException('Failed to retrieve trajet categories.');
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getVehicleStatuses(): array
    {
        $stmt = $this->db->query('SELECT id, nom, prix FROM status_voiture ORDER BY id ASC');
        if ($stmt === false) {
            throw new RuntimeException('Failed to retrieve vehicle categories.');
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTariffsByProductId(int $productId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.id AS status_voiture_id, s.nom AS status_voiture_nom, t.prix
             FROM tarifs_trajet t
             INNER JOIN status_voiture s ON s.id = t.status_voiture_id
             WHERE t.product_id = :product_id
             ORDER BY s.id ASC'
        );
        $stmt->execute([':product_id' => $productId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crée un trajet et retourne son ID inséré.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO products (
                    category_id, code, name, departure_city, arrival_city,
                    departure_at, vehicle_plate, unit_price, available_seats, is_active
                ) VALUES (
                    :category_id, :code, :name, :departure_city, :arrival_city,
                    :departure_at, :vehicle_plate, :unit_price, :available_seats, :is_active
                )';

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':category_id' => (int) $data['category_id'],
                ':code' => $this->nullableString($data['code'] ?? null),
                ':name' => trim((string) $data['name']),
                ':departure_city' => trim((string) $data['departure_city']),
                ':arrival_city' => trim((string) $data['arrival_city']),
                ':departure_at' => $this->nullableString($data['departure_at'] ?? null),
                ':vehicle_plate' => $this->nullableString($data['vehicle_plate'] ?? null),
                ':unit_price' => (int) $data['unit_price'],
                ':available_seats' => (int) $data['available_seats'],
                ':is_active' => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->saveTariffs($id, $data['tarifs'] ?? []);
            if ($ownsTransaction) {
                $this->db->commit();
            }

            return $id;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Met à jour un trajet existant.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE products
                SET category_id = :category_id,
                    code = :code,
                    name = :name,
                    departure_city = :departure_city,
                    arrival_city = :arrival_city,
                    departure_at = :departure_at,
                    vehicle_plate = :vehicle_plate,
                    unit_price = :unit_price,
                    available_seats = :available_seats,
                    is_active = :is_active
                WHERE id = :id';

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':category_id' => (int) $data['category_id'],
                ':code' => $this->nullableString($data['code'] ?? null),
                ':name' => trim((string) $data['name']),
                ':departure_city' => trim((string) $data['departure_city']),
                ':arrival_city' => trim((string) $data['arrival_city']),
                ':departure_at' => $this->nullableString($data['departure_at'] ?? null),
                ':vehicle_plate' => $this->nullableString($data['vehicle_plate'] ?? null),
                ':unit_price' => (int) $data['unit_price'],
                ':available_seats' => (int) $data['available_seats'],
                ':is_active' => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
            ]);
            $this->saveTariffs($id, $data['tarifs'] ?? []);
            if ($ownsTransaction) {
                $this->db->commit();
            }

            return $stmt->rowCount() > 0 || $this->findById($id) !== null;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Archive un trajet (is_active = 0) pour conserver l'historique des réservations.
     */
    public function archive(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE products SET is_active = 0 WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Vérifie si le trajet est déjà référencé dans des lignes de commande.
     */
    public function hasOrderLines(int $productId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM order_lines WHERE product_id = :product_id LIMIT 1');
        $stmt->execute([':product_id' => $productId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Suppression définitive uniquement si aucune ligne de commande n'y est rattachée.
     */
    public function hardDelete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param array<int|string, int> $tariffs
     */
    private function saveTariffs(int $productId, array $tariffs): void
    {
        $delete = $this->db->prepare('DELETE FROM tarifs_trajet WHERE product_id = :product_id');
        $delete->execute([':product_id' => $productId]);

        $insert = $this->db->prepare(
            'INSERT INTO tarifs_trajet (product_id, status_voiture_id, prix)
             VALUES (:product_id, :status_voiture_id, :prix)'
        );
        foreach ($tariffs as $statusId => $price) {
            $insert->execute([
                ':product_id' => $productId,
                ':status_voiture_id' => (int) $statusId,
                ':prix' => $price,
            ]);
        }
    }
}