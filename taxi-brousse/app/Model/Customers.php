<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

class Customers
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function paginate(string $search = '', string $status = 'active', int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $conditions = [];
        $params = [];
        if ($status === 'active') {
            $conditions[] = 'is_deleted = 0';
        } elseif ($status === 'deleted') {
            $conditions[] = 'is_deleted = 1';
        }

        if ($search !== '') {
            $conditions[] = '(full_name LIKE :name_search OR phone LIKE :phone_search OR cin_or_id LIKE :id_search OR address LIKE :address_search)';
            $term = '%' . $search . '%';
            $params += [
                ':name_search' => $term,
                ':phone_search' => $term,
                ':id_search' => $term,
                ':address_search' => $term,
            ];
        }

        $where = $conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $count = $this->db->prepare('SELECT COUNT(*) FROM customers' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT id, full_name, phone, cin_or_id, address, is_deleted, created_at,
                    (SELECT u.role FROM users u WHERE u.full_name = customers.full_name ORDER BY u.id DESC LIMIT 1) AS user_role
             FROM customers' . $where . '
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, full_name, phone, cin_or_id, address, is_deleted, created_at
             FROM customers
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $customer = $statement->fetch(PDO::FETCH_ASSOC);

        return $customer !== false ? $customer : null;
    }

    /**
     * @param array<string, string|null> $data
     */
    public function create(array $data): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO customers (full_name, phone, cin_or_id, address)
             VALUES (:full_name, :phone, :cin_or_id, :address)'
        );
        $statement->execute([
            ':full_name' => trim((string) $data['full_name']),
            ':phone' => $this->nullableString($data['phone']),
            ':cin_or_id' => $this->nullableString($data['cin_or_id']),
            ':address' => $this->nullableString($data['address']),
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, string|null> $data
     */
    public function update(int $id, array $data): bool
    {
        $statement = $this->db->prepare(
            'UPDATE customers
             SET full_name = :full_name, phone = :phone, cin_or_id = :cin_or_id, address = :address
             WHERE id = :id AND is_deleted = 0'
        );
        $statement->execute([
            ':id' => $id,
            ':full_name' => trim((string) $data['full_name']),
            ':phone' => $this->nullableString($data['phone']),
            ':cin_or_id' => $this->nullableString($data['cin_or_id']),
            ':address' => $this->nullableString($data['address']),
        ]);

        return $statement->rowCount() > 0;
    }

    public function softDelete(int $id): bool
    {
        $statement = $this->db->prepare(
            'UPDATE customers SET is_deleted = 1 WHERE id = :id AND is_deleted = 0'
        );
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function nullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}
