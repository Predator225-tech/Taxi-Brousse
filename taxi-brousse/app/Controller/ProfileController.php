<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\CsrfToken;
use App\Utils\MailSimulator;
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

        $flash = '';
        $sessionFlash = $this->session->get('profile_flash');
        if (is_string($sessionFlash) && $sessionFlash !== '') {
            $flash = $sessionFlash;
            $this->session->delete('profile_flash');
        }
        $this->renderProfile($user, '', $flash);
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

        $emailChanged = ($email !== (string) $user['email']);
        $verifyUrl = '';

        if ($emailChanged) {
            // Conserver l'ancienne adresse jusqu'à confirmation de la nouvelle
            $stmt = $this->db->prepare('UPDATE users SET full_name = :name, pending_email = :pending WHERE id = :id');
            $stmt->execute([
                ':name' => $fullName,
                ':pending' => $email,
                ':id' => (int) $user['id'],
            ]);

            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = gmdate('Y-m-d H:i:s', time() + 86400);
            $this->db->prepare(
                'INSERT INTO email_verifications (user_id, email, token_hash, expires_at)
                 VALUES (:uid, :email, :hash, :exp)'
            )->execute([
                ':uid' => (int) $user['id'],
                ':email' => $email,
                ':hash' => $tokenHash,
                ':exp' => $expiresAt,
            ]);

            $verifyUrl = '/verify-email?token=' . urlencode($rawToken);
            MailSimulator::send(
                $email,
                'Confirmez votre nouvelle adresse e-mail Taxi-Brousse',
                'Cliquez sur ce lien pour activer votre nouvelle adresse : http://localhost:8000' . $verifyUrl
            );
            $this->session->set('demo_verify_url', $verifyUrl);
            $user['pending_email'] = $email;
            $message = 'Nom mis à jour. Votre ancienne adresse reste active tant que la nouvelle (' . $email . ') n’est pas confirmée.';
        } else {
            $stmt = $this->db->prepare('UPDATE users SET full_name = :name WHERE id = :id');
            $stmt->execute([
                ':name' => $fullName,
                ':id' => (int) $user['id'],
            ]);
            $message = 'Profil mis à jour avec succès.';
        }

        // Mettre à jour la session (en gardant le rôle intact)
        $this->session->set('user', [
            'id' => (int) $user['id'],
            'full_name' => $fullName,
            'role' => (string) $user['role'],
            'email_verified' => (!empty($user['email_verified_at'])),
        ]);

        $user['full_name'] = $fullName;
        $this->renderProfile($user, '', $message);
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

    public function updatePreferences(): void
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

        $language = isset($data['language']) ? trim((string) $data['language']) : 'fr';
        if (!in_array($language, ['fr', 'en'], true)) {
            $language = 'fr';
        }
        $notifications = isset($data['notifications_enabled']) && (string) $data['notifications_enabled'] === '1' ? 1 : 0;

        $stmt = $this->db->prepare(
            "INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
             VALUES (:uid, :lang, :notif, datetime('now'))
             ON CONFLICT(user_id) DO UPDATE SET
                 language = excluded.language,
                 notifications_enabled = excluded.notifications_enabled,
                 updated_at = datetime('now')"
        );
        $stmt->execute([
            ':uid' => (int) $user['id'],
            ':lang' => $language,
            ':notif' => $notifications,
        ]);

        $this->session->set('profile_flash', 'Préférences enregistrées (' . strtoupper($language) . ').');
        $this->app->redirect('/profile');
    }

    public function switchLanguage(string $lang): void
    {
        $chosen = ($lang === 'en') ? 'en' : 'fr';
        $this->session->set('lang', $chosen);

        $authUser = $this->session->get('user');
        if (is_array($authUser) && isset($authUser['id'])) {
            $stmt = $this->db->prepare(
                "INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
                 VALUES (:uid, :lang, 1, datetime('now'))
                 ON CONFLICT(user_id) DO UPDATE SET
                     language = excluded.language,
                     updated_at = datetime('now')"
            );
            $stmt->execute([
                ':uid' => (int) $authUser['id'],
                ':lang' => $chosen,
            ]);
        }

        $redirectTo = '/';
        if (isset($_SERVER['HTTP_REFERER'])) {
            $refPath = parse_url((string) $_SERVER['HTTP_REFERER'], PHP_URL_PATH);
            $refQuery = parse_url((string) $_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
            if (is_string($refPath) && $refPath !== '' && strpos($refPath, '/language/') !== 0) {
                $redirectTo = $refPath . (is_string($refQuery) && $refQuery !== '' ? '?' . $refQuery : '');
            }
        }
        $this->app->redirect($redirectTo);
    }

    private function findCurrentUser(): ?array
    {
        $authUser = $this->session->get('user');
        if (!is_array($authUser) || !isset($authUser['id'])) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, password_hash, role, email_verified_at, pending_email
             FROM users WHERE id = :id AND is_active = 1'
        );
        $stmt->execute([':id' => (int) $authUser['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    private function renderProfile(array $user, string $error, string $success): void
    {
        $demoVerifyUrl = '';
        $storedUrl = $this->session->get('demo_verify_url');
        if (is_string($storedUrl) && $storedUrl !== '') {
            $demoVerifyUrl = $storedUrl;
            $this->session->delete('demo_verify_url');
        }

        $stmtPref = $this->db->prepare('SELECT language, notifications_enabled FROM user_preferences WHERE user_id = :uid');
        $stmtPref->execute([':uid' => (int) $user['id']]);
        $prefRow = $stmtPref->fetch(PDO::FETCH_ASSOC);
        $prefs = [
            'language' => ($prefRow && isset($prefRow['language'])) ? (string) $prefRow['language'] : 'fr',
            'notifications_enabled' => ($prefRow && isset($prefRow['notifications_enabled'])) ? (int) $prefRow['notifications_enabled'] : 1,
        ];

        $this->app->render('profile/index', [
            'user' => $user,
            'prefs' => $prefs,
            'csrfToken' => $this->csrf->get(),
            'error' => $error,
            'success' => $success,
            'demoVerifyUrl' => $demoVerifyUrl,
        ]);
    }
}