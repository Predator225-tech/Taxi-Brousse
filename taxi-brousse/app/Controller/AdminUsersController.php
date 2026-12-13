<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customers;
use App\Model\User;
use App\Utils\AuditLogger;
use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use PDO;

class AdminUsersController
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
        $this->renderList('', '');
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $fullName = isset($data['full_name']) ? trim((string) $data['full_name']) : '';
        $email = isset($data['email']) ? trim((string) $data['email']) : '';
        $password = isset($data['password']) ? (string) $data['password'] : '';
        $role = isset($data['role']) ? trim((string) $data['role']) : 'gestionnaire';

        if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
            $role = 'gestionnaire';
        }

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->renderList('Nom complet, e-mail valide et mot de passe (min. 8 caractères) obligatoires.', '');
            return;
        }

        $existing = new User($this->db);
        $existing->eq('email', $email)->find();
        if ($existing->isHydrated()) {
            $this->renderList('Cette adresse e-mail existe déjà.', '');
            return;
        }

        $user = new User($this->db);
        $user->full_name = $fullName;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_DEFAULT);
        $user->role = $role;
        $user->is_active = 1;
        $user->email_verified_at = gmdate('Y-m-d H:i:s');
        $user->save();

        $actor = $this->session->get('user');
        $actorId = is_array($actor) && isset($actor['id']) ? (int) $actor['id'] : null;
        AuditLogger::log($this->db, $actorId, 'user_create', 'user', (int) $user->id, 'Création compte ' . $role . ' pour ' . $email);

        // Créer aussi une fiche dans customers si inexistante pour visibilité dans l'onglet Utilisateurs
        $stmtCheck = $this->db->prepare('SELECT id FROM customers WHERE full_name = :name AND is_deleted = 0 LIMIT 1');
        $stmtCheck->execute([':name' => $fullName]);
        if ($stmtCheck->fetchColumn() === false) {
            $customers = new Customers($this->db);
            $customers->create([
                'full_name' => $fullName,
                'phone' => null,
                'cin_or_id' => null,
                'address' => null,
            ]);
        }

        $this->renderList('', 'Compte ' . $role . ' créé avec succès pour ' . $fullName . '.');
    }

    public function updateRole($id): void
    {
        $userId = (int) $id;
        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $role = isset($data['role']) ? trim((string) $data['role']) : '';
        if ($userId <= 0 || !in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
            $this->app->redirect('/admin/utilisateurs');
            return;
        }

        $stmtOld = $this->db->prepare('SELECT role FROM users WHERE id = :id');
        $stmtOld->execute([':id' => $userId]);
        $oldRole = (string) $stmtOld->fetchColumn();

        $stmt = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute([':role' => $role, ':id' => $userId]);

        $actor = $this->session->get('user');
        $actorId = is_array($actor) && isset($actor['id']) ? (int) $actor['id'] : null;
        AuditLogger::log($this->db, $actorId, 'role_change', 'user', $userId, 'Rôle modifié : ' . $oldRole . ' → ' . $role);

        $this->app->redirect('/admin/utilisateurs');
    }

    private function renderList(string $error, string $success): void
    {
        $users = $this->db->query(
            'SELECT id, full_name, email, role, is_active, created_at FROM users ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('admin/users/index', [
            'users' => $users,
            'csrfToken' => $this->csrf->get(),
            'error' => $error,
            'success' => $success,
        ]);
    }
}

