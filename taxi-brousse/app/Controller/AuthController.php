<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customers;
use App\Model\User;
use App\Utils\AuditLogger;
use App\Utils\CsrfToken;
use App\Utils\MailSimulator;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;
use PDO;

class AuthController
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

    public function showRegister(): void
    {
        $this->renderRegister([], []);
    }

    public function register(): void
    {
        $data = $this->app->request()->data->getData();
        $values = [
            'full_name' => trim($this->stringValue($data['full_name'] ?? '')),
            'email' => trim($this->stringValue($data['email'] ?? '')),
            'phone' => trim($this->stringValue($data['phone'] ?? '')),
            'cin_or_id' => trim($this->stringValue($data['cin_or_id'] ?? '')),
            'address' => trim($this->stringValue($data['address'] ?? '')),
        ];
        $password = $this->stringValue($data['password'] ?? '');

        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->app->response()->status(403);
            $this->renderRegister($values, ['global' => 'Le formulaire a expiré. Rechargez la page.']);
            return;
        }

        $errors = $this->validateRegistration($values, $password);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderRegister($values, $errors);
            return;
        }

        $existing = new User($this->db);
        $existing->eq('email', $values['email'])->find();
        if ($existing->isHydrated()) {
            $this->app->response()->status(422);
            $this->renderRegister($values, ['email' => 'Cette adresse email est déjà utilisée.']);
            return;
        }

        $user = new User($this->db);
        $user->full_name = $values['full_name'];
        $user->email = $values['email'];
        $user->password_hash = password_hash($password, PASSWORD_DEFAULT);
        $user->role = 'utilisateur';
        $user->is_active = 1;
        $user->save();

        $customers = new Customers($this->db);
        $customers->create([
            'full_name' => $values['full_name'],
            'phone' => $values['phone'],
            'cin_or_id' => $values['cin_or_id'],
            'address' => $values['address'],
        ]);

        // Générer un lien de vérification d'adresse e-mail (jeton haché SHA-256, 24h)
        $this->issueEmailVerification((int) $user->id, $values['email']);

        $this->app->redirect('/login');
    }

    public function showLogin(): void
    {
        $rememberedEmail = '';
        $rememberMe = false;
        if (isset($_COOKIE['remember_email']) && is_string($_COOKIE['remember_email'])) {
            $rememberedEmail = trim($_COOKIE['remember_email']);
            $rememberMe = ($rememberedEmail !== '');
        }
        $this->renderLogin($rememberedEmail, [], $rememberMe);
    }

    public function login(): void
    {
        $data = $this->app->request()->data->getData();
        $email = trim($this->stringValue($data['email'] ?? ''));
        $password = $this->stringValue($data['password'] ?? '');

        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->app->response()->status(403);
            $this->renderLogin($email, ['global' => 'Le formulaire a expiré. Rechargez la page.']);
            return;
        }

        $errors = [];
        if ($email === '') {
            $errors['email'] = 'L’adresse email est obligatoire.';
        } elseif (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Veuillez saisir une adresse email valide (254 caractères maximum).';
        }
        if ($password === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        }
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderLogin($email, $errors);
            return;
        }

        $user = new User($this->db);
        $user->eq('email', $email)->eq('is_active', 1)->find();
        if (!$user->isHydrated() || !password_verify($password, $user->password_hash)) {
            AuditLogger::log(
                $this->db,
                $user->isHydrated() ? (int) $user->id : null,
                'login_failed',
                'user',
                $user->isHydrated() ? (int) $user->id : null,
                'Échec de connexion pour ' . $email
            );
            $this->app->response()->status(422);
            $this->renderLogin($email, ['password' => 'Email ou mot de passe incorrect.']);
            return;
        }

        $rememberMe = isset($data['remember_me']) && (string) $data['remember_me'] === '1';
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            if ($rememberMe) {
                setcookie('remember_email', $email, time() + (30 * 86400), '/', '', false, true);
            } else {
                setcookie('remember_email', '', time() - 3600, '/', '', false, true);
            }
        }

        $verifiedAt = isset($user->email_verified_at) ? (string) $user->email_verified_at : '';
        $this->session->set('user', [
            'id' => (int) $user->id,
            'full_name' => $user->full_name,
            'role' => $user->role,
            'email_verified' => ($verifiedAt !== ''),
        ]);

        $this->app->redirect('/');
    }

    public function showForgotPassword(): void
    {
        $this->app->render('auth/forgot_password', [
            'email' => '',
            'error' => '',
            'success' => '',
            'resetUrl' => '',
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    public function forgotPassword(): void
    {
        $data = $this->app->request()->data->getData();
        $email = trim($this->stringValue($data['email'] ?? ''));

        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->app->response()->status(403);
            $this->app->render('auth/forgot_password', [
                'email' => $email,
                'error' => 'Le formulaire a expiré. Rechargez la page.',
                'success' => '',
                'resetUrl' => '',
                'csrfToken' => $this->csrf->get(),
            ]);
            return;
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->app->render('auth/forgot_password', [
                'email' => $email,
                'error' => 'Veuillez saisir une adresse e-mail valide.',
                'success' => '',
                'resetUrl' => '',
                'csrfToken' => $this->csrf->get(),
            ]);
            return;
        }

        // Limite de demandes : maximum 3 demandes par adresse sur 15 minutes
        $stmtLimit = $this->db->prepare(
            "SELECT COUNT(*) FROM password_resets
             WHERE email = :email AND created_at >= datetime('now', '-15 minutes')"
        );
        $stmtLimit->execute([':email' => $email]);
        $recentCount = (int) $stmtLimit->fetchColumn();
        if ($recentCount >= 3) {
            $this->app->response()->status(429);
            $this->app->render('auth/forgot_password', [
                'email' => $email,
                'error' => 'Trop de demandes rapprochées pour cette adresse. Veuillez patienter 15 minutes.',
                'success' => '',
                'resetUrl' => '',
                'csrfToken' => $this->csrf->get(),
            ]);
            return;
        }

        $user = new User($this->db);
        $user->eq('email', $email)->eq('is_active', 1)->find();
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 900); // 15 minutes

        $stmtInsert = $this->db->prepare(
            'INSERT INTO password_resets (user_id, email, token_hash, expires_at)
             VALUES (:user_id, :email, :token_hash, :expires_at)'
        );
        $stmtInsert->execute([
            ':user_id' => $user->isHydrated() ? (int) $user->id : null,
            ':email' => $email,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
        ]);

        $resetUrl = '';
        if ($user->isHydrated()) {
            $resetUrl = '/reset-password?token=' . urlencode($rawToken);
            MailSimulator::send(
                $email,
                'Réinitialisation de votre mot de passe Taxi-Brousse',
                'Cliquez sur ce lien (valable 15 minutes, usage unique) : http://localhost:8000' . $resetUrl
            );
        }

        // Message strictement identique que le compte existe ou non
        $this->app->render('auth/forgot_password', [
            'email' => $email,
            'error' => '',
            'success' => 'Si un compte actif correspond à cet e-mail, un lien de réinitialisation a été envoyé (valable 15 minutes).',
            'resetUrl' => $resetUrl,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    public function showResetPassword(): void
    {
        $query = $this->app->request()->query;
        $token = isset($query['token']) ? trim((string) $query['token']) : '';
        $record = $this->findValidResetToken($token);

        if (!$record) {
            $this->app->render('auth/forgot_password', [
                'email' => '',
                'error' => 'Ce lien de réinitialisation est invalide, déjà utilisé ou a expiré.',
                'success' => '',
                'resetUrl' => '',
                'csrfToken' => $this->csrf->get(),
            ]);
            return;
        }

        $this->app->render('auth/reset_password', [
            'resetToken' => $token,
            'error' => '',
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    public function resetPassword(): void
    {
        $data = $this->app->request()->data->getData();
        $token = trim($this->stringValue($data['token'] ?? ''));
        $newPassword = $this->stringValue($data['new_password'] ?? '');
        $confirmPassword = $this->stringValue($data['confirm_password'] ?? '');

        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $record = $this->findValidResetToken($token);
        if (!$record || empty($record['user_id'])) {
            $this->app->render('auth/forgot_password', [
                'email' => '',
                'error' => 'Ce lien de réinitialisation est invalide, déjà utilisé ou a expiré.',
                'success' => '',
                'resetUrl' => '',
                'csrfToken' => $this->csrf->get(),
            ]);
            return;
        }

        if (strlen($newPassword) < 8) {
            $this->app->render('auth/reset_password', [
                'resetToken' => $token,
                'error' => 'Le mot de passe doit contenir au moins 8 caractères.',
                'csrfToken' => $this->csrf->get(),
            ]);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $this->app->render('auth/reset_password', [
                'resetToken' => $token,
                'error' => 'Les deux mots de passe ne correspondent pas.',
                'csrfToken' => $this->csrf->get(),
            ]);
            return;
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                ->execute([':hash' => $hash, ':id' => (int) $record['user_id']]);
            $this->db->prepare("UPDATE password_resets SET used_at = datetime('now') WHERE id = :id")
                ->execute([':id' => (int) $record['id']]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        AuditLogger::log($this->db, (int) $record['user_id'], 'password_reset', 'user', (int) $record['user_id'], 'Mot de passe réinitialisé');
        $this->app->redirect('/login');
    }

    public function verifyEmail(): void
    {
        $query = $this->app->request()->query;
        $token = isset($query['token']) ? trim((string) $query['token']) : '';
        if ($token === '') {
            $this->app->halt(400, 'Jeton de vérification manquant.');
            return;
        }

        $tokenHash = hash('sha256', $token);
        $stmt = $this->db->prepare(
            "SELECT id, user_id, email FROM email_verifications
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > datetime('now')
             LIMIT 1"
        );
        $stmt->execute([':hash' => $tokenHash]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            $this->app->halt(400, 'Lien de vérification invalide, déjà utilisé ou expiré.');
            return;
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE users
                 SET email = :email, email_verified_at = datetime('now'), pending_email = NULL
                 WHERE id = :id"
            )->execute([
                ':email' => (string) $record['email'],
                ':id' => (int) $record['user_id'],
            ]);

            $this->db->prepare("UPDATE email_verifications SET used_at = datetime('now') WHERE id = :id")
                ->execute([':id' => (int) $record['id']]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }

        $authUser = $this->session->get('user');
        if (is_array($authUser) && isset($authUser['id']) && (int) $authUser['id'] === (int) $record['user_id']) {
            $authUser['email_verified'] = true;
            $this->session->set('user', $authUser);
            $this->session->set('profile_flash', 'Votre adresse e-mail (' . $record['email'] . ') est maintenant vérifiée.');
            $this->app->redirect('/profile');
            return;
        }

        $this->app->redirect('/login');
    }

    public function resendVerification(): void
    {
        $authUser = $this->session->get('user');
        if (!is_array($authUser) || !isset($authUser['id'])) {
            $this->app->redirect('/login');
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $stmt = $this->db->prepare('SELECT id, email, pending_email FROM users WHERE id = :id');
        $stmt->execute([':id' => (int) $authUser['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $targetEmail = !empty($row['pending_email']) ? (string) $row['pending_email'] : (string) $row['email'];
            $url = $this->issueEmailVerification((int) $row['id'], $targetEmail);
            $this->session->set('demo_verify_url', $url);
            $this->session->set('profile_flash', 'Un nouveau lien de vérification a été envoyé à ' . $targetEmail . ' (voir app/log/mail.log).');
        }

        $this->app->redirect('/profile');
    }

    private function findValidResetToken(string $rawToken): ?array
    {
        if ($rawToken === '') {
            return null;
        }
        $tokenHash = hash('sha256', $rawToken);
        $stmt = $this->db->prepare(
            "SELECT id, user_id, email FROM password_resets
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > datetime('now')
             LIMIT 1"
        );
        $stmt->execute([':hash' => $tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    private function issueEmailVerification(int $userId, string $email): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 86400); // 24 heures

        $this->db->prepare(
            'INSERT INTO email_verifications (user_id, email, token_hash, expires_at)
             VALUES (:user_id, :email, :token_hash, :expires_at)'
        )->execute([
            ':user_id' => $userId,
            ':email' => $email,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
        ]);

        $url = '/verify-email?token=' . urlencode($rawToken);
        MailSimulator::send(
            $email,
            'Vérifiez votre adresse e-mail Taxi-Brousse',
            'Confirmez votre adresse en ouvrant ce lien (valable 24h) : http://localhost:8000' . $url
        );

        return $url;
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->app->redirect('/login');
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validateRegistration(array $values, string $password): array
    {
        $errors = [];
        if ($values['full_name'] === '') {
            $errors['full_name'] = 'Le nom complet est obligatoire.';
        } elseif (strlen($values['full_name']) > 150) {
            $errors['full_name'] = 'Le nom complet ne peut pas dépasser 150 caractères.';
        }
        if ($values['email'] === '') {
            $errors['email'] = 'L’adresse email est obligatoire.';
        } elseif (strlen($values['email']) > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Veuillez saisir une adresse email valide (254 caractères maximum).';
        }
        if ($password === '') {
            $errors['password'] = 'Le mot de passe est obligatoire.';
        } elseif (preg_match('/^.{8,}$/us', $password) !== 1) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        foreach ([
            'phone' => ['Téléphone', 32],
            'cin_or_id' => ['CIN / Identifiant', 64],
            'address' => ['Adresse', 255],
        ] as $field => [$label, $maximum]) {
            if (strlen($values[$field]) > $maximum) {
                $errors[$field] = $label . ' ne peut pas dépasser ' . $maximum . ' caractères.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderRegister(array $values, array $errors): void
    {
        $this->app->render('auth/register', [
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderLogin(string $email, array $errors, bool $rememberMe = false): void
    {
        $this->app->render('auth/login', [
            'email' => $email,
            'errors' => $errors,
            'rememberMe' => $rememberMe,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}