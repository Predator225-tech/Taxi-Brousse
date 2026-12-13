<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use PDO;

class ProfileController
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
        $user = $this->findCurrentUser();
        if (!$user) {
            $this->app->redirect('/login');
            return;
        }

        $this->renderProfile($user, '', '');
    }

    public function updateInfo(): void
    {
        $user = $this->findCurrentUser();
        if (!$user) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        // Sécurité : refuser explicitement toute tentative de modification du rôle
        if (isset($data['role'])) {
            $this->app->halt(403, 'Action interdite : le rôle ne peut pas être modifié depuis le profil.');
            return;
        }

        $fullName = isset($data['full_name']) ? trim((string) $data['full_name']) : '';
        $email = isset($data['email']) ? trim((string) $data['email']) : '';

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->renderProfile($user, 'Veuillez saisir un nom valide et une adresse e-mail valide.', '');
            return;
        }

        // Vérifier que l'email n'est pas déjà utilisé par un autre compte
        $stmtCheck = $this->db->prepare('SELECT id FROM users WHERE email = :email AND id != :id');
        $stmtCheck->execute([':email' => $email, ':id' => (int) $user['id']]);
        if ($stmtCheck->fetch(PDO::FETCH_ASSOC)) {
            $this->renderProfile($user, 'Cette adresse e-mail est déjà utilisée par un autre compte.', '');
            return;
        }

        // La requête ne modifie JAMAIS la colonne role
        $stmt = $this->db->prepare('UPDATE users SET full_name = :name, email = :email WHERE id = :id');
        $stmt->execute([
            ':name' => $fullName,
            ':email' => $email,
            ':id' => (int) $user['id'],
        ]);

        // Mettre à jour la session (en gardant le rôle intact)
        $this->session->set('user', [
            'id' => (int) $user['id'],
            'full_name' => $fullName,
            'role' => (string) $user['role'],
        ]);

        $user['full_name'] = $fullName;
        $user['email'] = $email;
        $this->renderProfile($user, '', 'Profil mis à jour avec succès.');
    }

    public function updatePassword(): void
    {
        $user = $this->findCurrentUser();
        if (!$user) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        if (isset($data['role'])) {
            $this->app->halt(403, 'Action interdite : le rôle ne peut pas être modifié depuis le profil.');
            return;
        }

        $currentPassword = isset($data['current_password']) ? (string) $data['current_password'] : '';
        $newPassword = isset($data['new_password']) ? (string) $data['new_password'] : '';
        $confirmPassword = isset($data['confirm_password']) ? (string) $data['confirm_password'] : '';

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            $this->renderProfile($user, 'L’ancien mot de passe est incorrect.', '');
            return;
        }

        if (strlen($newPassword) < 8) {
            $this->renderProfile($user, 'Le nouveau mot de passe doit contenir au moins 8 caractères.', '');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $this->renderProfile($user, 'La confirmation ne correspond pas au nouveau mot de passe.', '');
            return;
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $newHash, ':id' => (int) $user['id']]);

        $this->renderProfile($user, '', 'Mot de passe modifié avec succès.');
    }

    private function findCurrentUser(): ?array
    {
        $authUser = $this->session->get('user');
        if (!is_array($authUser) || !isset($authUser['id'])) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE id = :id AND is_active = 1');
        $stmt->execute([':id' => (int) $authUser['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    private function renderProfile(array $user, string $error, string $success): void
    {
        $this->app->render('profile/index', [
            'user' => $user,
            'csrfToken' => $this->csrf->get(),
            'error' => $error,
            'success' => $success,
        ]);
    }
}