<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customers;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class ClientsController
{
    /** @var Engine */
    private $app;

    private Customers $customers;

    private Session $session;

    private CsrfToken $csrf;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session, CsrfToken $csrf)
    {
        $this->app = $app;
        $this->customers = new Customers($db);
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $search = trim($this->stringValue($query['q'] ?? ''));
        $status = $this->stringValue($query['status'] ?? 'active');
        if (!in_array($status, ['active', 'deleted', 'all'], true)) {
            $status = 'active';
        }
        $perPage = max(1, min(100, (int) $this->stringValue($query['per_page'] ?? '10')));

        $pagination = $this->customers->paginate(
            $search,
            $status,
            max(1, (int) $this->stringValue($query['page'] ?? '1')),
            $perPage
        );

        $this->app->render('clients/index', [
            'title' => 'Clients',
            'pagination' => $pagination,
            'filters' => ['q' => $search, 'status' => $status, 'per_page' => $perPage],
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(int|string $id): void
    {
        $id = (int) $id;
        $customer = $id > 0 ? $this->customers->findById($id) : null;
        if ($customer === null) {
            $this->renderNotFound('Client introuvable.');
            return;
        }

        $this->app->render('clients/show', [
            'title' => 'Client — ' . $customer['full_name'],
            'customer' => $customer,
            'csrfToken' => $this->csrf->get(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function createForm(): void
    {
        $this->renderForm('create', [
            'id' => null,
            'full_name' => '',
            'phone' => '',
            'cin_or_id' => '',
            'address' => '',
            'is_deleted' => 0,
        ], []);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        $input = $this->extractInput($data);
        $errors = $this->validate($input);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm('create', $input, $errors);
            return;
        }

        try {
            $id = $this->customers->create($input);
            $this->setFlash('success', 'Client créé avec succès.');
            $this->app->redirect('/clients/' . $id);
        } catch (PDOException $exception) {
            error_log('ClientsController::store error: ' . $exception->getMessage());
            $this->app->response()->status(500);
            $errors['global'] = 'Impossible d’enregistrer le client.';
            $this->renderForm('create', $input, $errors);
        }
    }

    public function editForm(int|string $id): void
    {
        $id = (int) $id;
        $customer = $id > 0 ? $this->customers->findById($id) : null;
        if ($customer === null || (int) $customer['is_deleted'] === 1) {
            $this->renderNotFound('Client introuvable.');
            return;
        }

        $this->renderForm('edit', $customer, []);
    }

    public function update(int|string $id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        $customer = $id > 0 ? $this->customers->findById($id) : null;
        if ($customer === null || (int) $customer['is_deleted'] === 1) {
            $this->renderNotFound('Client introuvable.');
            return;
        }

        $input = $this->extractInput($data);
        $errors = $this->validate($input);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $input['id'] = $id;
            $this->renderForm('edit', $input, $errors);
            return;
        }

        try {
            if (!$this->customers->update($id, $input)) {
                $this->renderNotFound('Client introuvable.');
                return;
            }
            $this->setFlash('success', 'Client modifié avec succès.');
            $this->app->redirect('/clients/' . $id);
        } catch (PDOException $exception) {
            error_log('ClientsController::update error #' . $id . ': ' . $exception->getMessage());
            $this->app->response()->status(500);
            $errors['global'] = 'Impossible de modifier le client.';
            $input['id'] = $id;
            $this->renderForm('edit', $input, $errors);
        }
    }

    public function deleteConfirm(int|string $id): void
    {
        $id = (int) $id;
        $customer = $id > 0 ? $this->customers->findById($id) : null;
        if ($customer === null || (int) $customer['is_deleted'] === 1) {
            $this->renderNotFound('Client introuvable.');
            return;
        }

        $this->app->render('clients/delete', [
            'title' => 'Supprimer le client',
            'customer' => $customer,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    public function delete(int|string $id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        if ($id <= 0 || !$this->customers->softDelete($id)) {
            $this->renderNotFound('Client introuvable.');
            return;
        }

        $this->setFlash('success', 'Client supprimé (suppression logique).');
        $this->app->redirect('/clients');
    }

    /**
     * @param array<string, mixed> $customer
     * @param array<string, string> $errors
     */
    private function renderForm(string $mode, array $customer, array $errors): void
    {
        $this->app->render('clients/form', [
            'title' => $mode === 'create' ? 'Nouveau client' : 'Modifier le client',
            'mode' => $mode,
            'customer' => $customer,
            'errors' => $errors,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{full_name: string, phone: string, cin_or_id: string, address: string}
     */
    private function extractInput(array $data): array
    {
        return [
            'full_name' => trim($this->stringValue($data['full_name'] ?? '')),
            'phone' => trim($this->stringValue($data['phone'] ?? '')),
            'cin_or_id' => trim($this->stringValue($data['cin_or_id'] ?? '')),
            'address' => trim($this->stringValue($data['address'] ?? '')),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function validate(array $input): array
    {
        $errors = [];
        if ($input['full_name'] === '') {
            $errors['full_name'] = 'Le nom complet est obligatoire.';
        } elseif (strlen($input['full_name']) > 150) {
            $errors['full_name'] = 'Le nom complet ne peut pas dépasser 150 caractères.';
        }

        foreach ([
            'phone' => ['Téléphone', 32],
            'cin_or_id' => ['CIN / Identifiant', 64],
            'address' => ['Adresse', 255],
        ] as $field => [$label, $maximum]) {
            if (strlen($input[$field]) > $maximum) {
                $errors[$field] = $label . ' ne peut pas dépasser ' . $maximum . ' caractères.';
            }
        }

        return $errors;
    }

    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function renderNotFound(string $message): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/error', [
            'title' => 'Introuvable',
            'message' => $message,
        ]);
    }

    private function renderForbidden(): void
    {
        $this->app->response()->status(403);
        $this->app->render('errors/error', [
            'title' => 'Requête refusée',
            'message' => 'Le formulaire a expiré ou son jeton de sécurité est invalide. Rechargez la page.',
        ]);
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function consumeFlash(): ?array
    {
        $flash = $this->session->get('flash');
        $this->session->delete('flash');

        if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
            return null;
        }

        return [
            'type' => (string) $flash['type'],
            'message' => (string) $flash['message'],
        ];
    }
}
