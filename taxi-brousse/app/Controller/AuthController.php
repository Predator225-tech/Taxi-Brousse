<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customers;
use App\Model\User;
use App\Utils\CsrfToken;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;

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

        $this->app->redirect('/login');
    }

    public function showLogin(): void
    {
        $this->renderLogin('', []);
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
            $this->app->response()->status(422);
            $this->renderLogin($email, ['password' => 'Email ou mot de passe incorrect.']);
            return;
        }

        $this->session->set('user', [
            'id' => (int) $user->id,
            'full_name' => $user->full_name,
            'role' => $user->role,
        ]);

        $this->app->redirect('/');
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
    private function renderLogin(string $email, array $errors): void
    {
        $this->app->render('auth/login', [
            'email' => $email,
            'errors' => $errors,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}