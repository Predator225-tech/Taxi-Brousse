<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Trajets;
use App\Utils\CsrfToken;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class TrajetsController
{
    /** @var Engine */
    private $app;

    private Trajets $trajets;

    private Session $session;

    private CsrfToken $csrf;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session, CsrfToken $csrf)
    {
        $this->app = $app;
        $this->trajets = new Trajets($db);
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $search = trim($this->stringValue($query['q'] ?? ''));
        $categoryId = $this->stringValue($query['category_id'] ?? '') !== ''
            ? (int) $this->stringValue($query['category_id'])
            : null;
        $status = $this->stringValue($query['status'] ?? 'active');
        if (!in_array($status, ['active', 'inactive', 'all'], true)) {
            $status = 'active';
        }
        $onlyActive = match ($status) {
            'all' => null,
            'inactive' => 0,
            default => 1,
        };
        $date = '';
        if (isset($query['date'])) {
            # code...
            $date = trim((string) $query ['date']);
        }
        $sortBy = $this->stringValue($query['sort'] ?? 'created_at');
        $sortDir = strtoupper($this->stringValue($query['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $page = max(1, (int) $this->stringValue($query['page'] ?? '1'));
        $perPage = max(1, min(100, (int) $this->stringValue($query['per_page'] ?? '10')));

        $this->app->render('trajets/index', [
            'title' => 'Trajets & Billetterie',
            'pagination' => $this->trajets->paginate(
                search: $search,
                categoryId: $categoryId,
                onlyActive: $onlyActive,
                sortBy: $sortBy,
                sortDir: $sortDir,
                page: $page,
                perPage: $perPage,
                date:$date
            ),
            'categories' => $this->trajets->getCategories(),
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'status' => $status,
                'sort' => $sortBy,
                'dir' => $sortDir,
                'per_page' => $perPage,
                'date'=>$date
            ],
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(int|string $id): void
    {
        $id = (int) $id;
        $trajet = $id > 0 ? $this->trajets->findById($id) : null;
        if ($trajet === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        $this->app->render('trajets/show', [
            'title' => 'Trajet — ' . $trajet['name'],
            'trajet' => $trajet,
            'tarifs' => $this->trajets->getTariffsByProductId($id),
            'hasOrderLines' => $this->trajets->hasOrderLines($id),
            'csrfToken' => $this->csrf->get(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function createForm(): void
    {
        $categories = $this->trajets->getCategories();
        $tarifs = [];
        foreach ($this->trajets->getVehicleStatuses() as $status) {
            $tarifs[(int) $status['id']] = '';
        }
        $this->renderForm('create', $categories, [
            'id' => null,
            'category_id' => $categories[0]['id'] ?? 1,
            'code' => '',
            'name' => '',
            'departure_city' => '',
            'arrival_city' => '',
            'departure_at' => '',
            'vehicle_plate' => '',
            'unit_price' => 0,
            'tarifs' => $tarifs,
            'available_seats' => 15,
            'is_active' => 1,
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
            $this->renderForm('create', $this->trajets->getCategories(), $input, $errors);
            return;
        }

        try {
            $id = $this->trajets->create($input);
            $this->setFlash('success', 'Trajet créé avec succès.');
            $this->app->redirect('/trajets/' . $id);
        } catch (PDOException $exception) {
            error_log('TrajetsController::store error: ' . $exception->getMessage());
            $this->app->response()->status(500);
            $errors['global'] = 'Impossible d’enregistrer le trajet. Vérifiez le code et la catégorie.';
            $this->renderForm('create', $this->trajets->getCategories(), $input, $errors);
        }
    }

    public function editForm(int|string $id): void
    {
        $id = (int) $id;
        $trajet = $id > 0 ? $this->trajets->findById($id) : null;
        if ($trajet === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        $trajet['tarifs'] = [];
        foreach ($this->trajets->getTariffsByProductId($id) as $tarif) {
            $trajet['tarifs'][(int) $tarif['status_voiture_id']] = (int) $tarif['prix'];
        }
        $this->renderForm('edit', $this->trajets->getCategories(), $trajet, []);
    }

    public function update(int|string $id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        $existing = $id > 0 ? $this->trajets->findById($id) : null;
        if ($existing === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        $input = $this->extractInput($data);
        $input['id'] = $id;
        $errors = $this->validate($input);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm('edit', $this->trajets->getCategories(), $input, $errors);
            return;
        }

        try {
            if (!$this->trajets->update($id, $input)) {
                $this->renderNotFound('Trajet introuvable.');
                return;
            }
            $this->setFlash('success', 'Trajet mis à jour.');
            $this->app->redirect('/trajets/' . $id);
        } catch (PDOException $exception) {
            error_log('TrajetsController::update error #' . $id . ': ' . $exception->getMessage());
            $this->app->response()->status(500);
            $errors['global'] = 'Impossible de modifier le trajet.';
            $this->renderForm('edit', $this->trajets->getCategories(), $input, $errors);
        }
    }

    public function deleteConfirm(int|string $id): void
    {
        $id = (int) $id;
        $trajet = $id > 0 ? $this->trajets->findById($id) : null;
        if ($trajet === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        $this->app->render('trajets/delete', [
            'title' => 'Supprimer le trajet',
            'trajet' => $trajet,
            'hasOrderLines' => $this->trajets->hasOrderLines($id),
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

        $trajet = $id > 0 ? $this->trajets->findById($id) : null;
        if ($trajet === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        try {
            if ($this->trajets->hasOrderLines($id)) {
                $this->trajets->archive($id);
                $this->setFlash('success', 'Trajet archivé car il est lié à des réservations existantes.');
            } else {
                $this->trajets->hardDelete($id);
                $this->setFlash('success', 'Trajet supprimé définitivement.');
            }
            $this->app->redirect('/trajets');
        } catch (PDOException $exception) {
            error_log('TrajetsController::delete error #' . $id . ': ' . $exception->getMessage());
            $this->setFlash('error', 'Impossible de supprimer le trajet.');
            $this->app->redirect('/trajets/' . $id);
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function extractInput(array $data): array
    {
        $departureAt = trim($this->stringValue($data['departure_at'] ?? ''));
        if ($departureAt !== '') {
            $departureAt = str_replace('T', ' ', $departureAt);
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $departureAt) === 1) {
                $departureAt .= ':00';
            }
        }

        $tariffData = is_array($data['tarifs'] ?? null) ? $data['tarifs'] : [];
        $tarifs = [];
        $unitPrice = -1;
        foreach ($this->trajets->getVehicleStatuses() as $status) {
            $statusId = (int) $status['id'];
            $rawPrice = $tariffData[$statusId] ?? null;
            $price = filter_var($rawPrice, FILTER_VALIDATE_INT);
            $tarifs[$statusId] = $price !== false ? (int) $price : -1;
            if ($status['nom'] === 'Standard') {
                $unitPrice = $tarifs[$statusId];
            }
        }

        return [
            'category_id' => (int) $this->stringValue($data['category_id'] ?? '0'),
            'code' => trim($this->stringValue($data['code'] ?? '')),
            'name' => trim($this->stringValue($data['name'] ?? '')),
            'departure_city' => trim($this->stringValue($data['departure_city'] ?? '')),
            'arrival_city' => trim($this->stringValue($data['arrival_city'] ?? '')),
            'departure_at' => $departureAt,
            'vehicle_plate' => trim($this->stringValue($data['vehicle_plate'] ?? '')),
            'unit_price' => $unitPrice,
            'tarifs' => $tarifs,
            'available_seats' => filter_var($data['available_seats'] ?? 0, FILTER_VALIDATE_INT) !== false
                ? (int) $data['available_seats']
                : -1,
            'is_active' => isset($data['is_active']) ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function validate(array $input): array
    {
        $errors = [];
        $categoryExists = false;
        foreach ($this->trajets->getCategories() as $category) {
            if ((int) $category['id'] === (int) ($input['category_id'] ?? 0)) {
                $categoryExists = true;
                break;
            }
        }
        if (!$categoryExists) {
            $errors['category_id'] = 'Veuillez choisir une catégorie.';
        }
        if ((string) ($input['name'] ?? '') === '') {
            $errors['name'] = 'Le libellé du trajet est obligatoire.';
        } elseif (strlen((string) $input['name']) > 150) {
            $errors['name'] = 'Le libellé du trajet ne peut pas dépasser 150 caractères.';
        }

        $departure = (string) ($input['departure_city'] ?? '');
        $arrival = (string) ($input['arrival_city'] ?? '');
        if ($departure === '') {
            $errors['departure_city'] = 'La ville de départ est obligatoire.';
        } elseif (strlen($departure) > 100) {
            $errors['departure_city'] = 'La ville de départ ne peut pas dépasser 100 caractères.';
        }
        if ($arrival === '') {
            $errors['arrival_city'] = 'La ville d’arrivée est obligatoire.';
        } elseif (mb_strtolower($departure) === mb_strtolower($arrival)) {
            $errors['arrival_city'] = 'La ville d’arrivée doit être différente du départ.';
        } elseif (strlen($arrival) > 100) {
            $errors['arrival_city'] = 'La ville d’arrivée ne peut pas dépasser 100 caractères.';
        }
        if (strlen((string) ($input['code'] ?? '')) > 32) {
            $errors['code'] = 'Le code ne peut pas dépasser 32 caractères.';
        }
        if (strlen((string) ($input['vehicle_plate'] ?? '')) > 32) {
            $errors['vehicle_plate'] = 'L’immatriculation ne peut pas dépasser 32 caractères.';
        }

        foreach ($this->trajets->getVehicleStatuses() as $status) {
            $statusId = (int) $status['id'];
            if (!isset($input['tarifs'][$statusId]) || (int) $input['tarifs'][$statusId] <= 0) {
                $errors['tarifs_' . $statusId] = 'Indiquez un tarif supérieur à zéro pour cette catégorie.';
            }
        }
        if ((int) ($input['unit_price'] ?? -1) <= 0) {
            $errors['tarifs'] = 'Le tarif Standard du trajet est obligatoire.';
        }
        if ((int) ($input['available_seats'] ?? -1) < 0) {
            $errors['available_seats'] = 'Le nombre de places doit être positif ou nul.';
        }

        $departureAt = (string) ($input['departure_at'] ?? '');
        if ($departureAt !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $departureAt);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $parsed === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            ) {
                $errors['departure_at'] = 'La date et l’heure de départ sont invalides.';
            }
        }

        return $errors;
    }

    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param array<int, array<string, mixed>> $categories
     * @param array<string, mixed> $trajet
     * @param array<string, string> $errors
     */
    private function renderForm(string $mode, array $categories, array $trajet, array $errors): void
    {
        $this->app->render('trajets/form', [
            'title' => $mode === 'create' ? 'Nouveau trajet' : 'Modifier le trajet',
            'mode' => $mode,
            'categories' => $categories,
            'statutsVoiture' => $this->trajets->getVehicleStatuses(),
            'trajet' => $trajet,
            'errors' => $errors,
            'csrfToken' => $this->csrf->get(),
        ]);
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
