<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use PDO;

class AuditController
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
        $action = isset($query['action']) ? trim((string) $query['action']) : '';
        $userId = isset($query['user_id']) && (string) $query['user_id'] !== '' ? (int) $query['user_id'] : 0;
        $date = isset($query['date']) ? trim((string) $query['date']) : '';
        $page = isset($query['page']) ? max(1, (int) $query['page']) : 1;
        $perPage = 15;

        $where = [];
        $params = [];

        if ($action !== '') {
            $where[] = 'a.action = :action';
            $params[':action'] = $action;
        }
        if ($userId > 0) {
            $where[] = 'a.user_id = :user_id';
            $params[':user_id'] = $userId;
        }
        if ($date !== '') {
            $where[] = 'date(a.created_at) = :date';
            $params[':date'] = $date;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM audit_logs a {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT a.id, a.action, a.entity_type, a.entity_id, a.details, a.created_at,
                       u.full_name AS user_name, u.role AS user_role
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                {$whereSql}
                ORDER BY a.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $actions = $this->db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC')->fetchAll(PDO::FETCH_COLUMN);
        $users = $this->db->query('SELECT id, full_name, role FROM users ORDER BY full_name ASC')->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('admin/journal/index', [
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users,
            'filters' => [
                'action' => $action,
                'user_id' => $userId,
                'date' => $date,
            ],
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'total_pages' => $totalPages,
            ],
        ]);
    }
}

