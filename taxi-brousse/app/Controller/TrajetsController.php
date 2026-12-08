<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Trajets;
use Flight;
use Throwable;

class TrajetsController
{
    private Trajets $trajets;

    public function __construct(Trajets $trajets)
    {
        $this->trajets = $trajets;
    }

    public function index(): void
    {
        $query = Flight::request()->query;

        $search = trim((string) ($query['q'] ?? ''));
        $categoryId = isset($query['category_id']) && $query['category_id'] !== ''
            ? (int) $query['category_id']
            : null;
        $statusParam = (string) ($query['status'] ?? 'active');
        $onlyActive = match ($statusParam) {
            'all' => null,
            'inactive' => 0,
            default => 1,
        };
        $sortBy = (string) ($query['sort'] ?? 'created_at');
        $sortDir = strtoupper((string) ($query['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($query['per_page'] ?? 10)));

        $pagination = $this->trajets->paginate(
            search: $search,
            categoryId: $categoryId,
            onlyActive: $onlyActive,
            sortBy: $sortBy,
            sortDir: $sortDir,
            page: $page,
            perPage: $perPage
        );

        Flight::render('trajets/index', [
            'title' => 'Trajets & Billetterie',
            'pagination' => $pagination,
            'categories' => $this->trajets->getCategories(),
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'status' => $statusParam,
                'sort' => $sortBy,
                'dir' => $sortDir,
                'per_page' => $perPage,
            ],
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(int $id): void
    {
        if ($id <= 0) {
            $this->renderNotFound('Identifiant de trajet invalide.');
            return;
        }

        $trajet = $this->trajets->findById($id);
        if ($trajet === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        Flight::render('trajets/show', [
            'title' => 'Trajet — ' . $trajet['name'],
            'trajet' => $trajet,
            'hasOrderLines' => $this->trajets->hasOrderLines($id),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function createForm(): void
    {
        $categories = $this->trajets->getCategories();

        Flight::render('trajets/form', [
            'title' => 'Nouveau trajet',
            'mode' => 'create',
            'categories' => $categories,
            'trajet' => [
                'id' => null,
                'category_id' => $categories[0]['id'] ?? 1,
                'code' => '',
                'name' => '',
                'departure_city' => '',
                'arrival_city' => '',
                'departure_at' => '',
                'vehicle_plate' => '',
                'unit_price' => 0,
                'available_seats' => 15,
                'is_active' => 1,
            ],
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        $input = $this->extractInput();
        $errors = $this->validate($input);

        if ($errors !== []) {
            Flight::response()->status(422);
            Flight::render('trajets/form', [
                'title' => 'Nouveau trajet',
                'mode' => 'create',
                'categories' => $this->trajets->getCategories(),
                'trajet' => $input,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $newId = $this->trajets->create($input);
            $this->setFlash('success', 'Trajet créé avec succès.');
            Flight::redirect('/trajets/' . $newId);
        } catch (Throwable $e) {
            error_log('TrajetsController::store error: ' . $e->getMessage());
            Flight::response()->status(500);
            Flight::render('trajets/form', [
                'title' => 'Nouveau trajet',
                'mode' => 'create',
                'categories' => $this->trajets->getCategories(),
                'trajet' => $input,
                'errors' => [
                    'global' => 'Impossible d\'enregistrer le trajet. Vérifiez que le code est unique.',
                ],
            ]);
        }
    }

    public function editForm(int $id): void
    {
        if ($id <= 0) {
            $this->renderNotFound('Identifiant de trajet invalide.');
            return;
        }

        $trajet = $this->trajets->findById($id);
        if ($trajet === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        Flight::render('trajets/form', [
            'title' => 'Modifier — ' . $trajet['name'],
            'mode' => 'edit',
            'categories' => $this->trajets->getCategories(),
            'trajet' => $trajet,
            'errors' => [],
        ]);
    }

    public function update(int $id): void
    {
        if ($id <= 0) {
            $this->renderNotFound('Identifiant de trajet invalide.');
            return;
        }

        $existing = $this->trajets->findById($id);
        if ($existing === null) {
            $this->renderNotFound('Trajet introuvable.');
            return;
        }

        $input = $this->extractInput();
        $input['id'] = $id;
        $errors = $this->validate($input);

        if ($errors !== []) {
            Flight::response()->status(422);
            Flight::render('trajets/form', [
                'title' => 'Modifier — ' . $existing['name'],
                'mode' => 'edit',
                'categories' => $this->trajets->getCategories(),
                'trajet' => $input,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $this->trajets->update($id, $input);
            $this->setFlash('success', 'Trajet mis à jour.');
            Flight::redirect('/trajets/' . $id);
        } catch (Throwable $e) {
            error_log('TrajetsController::update error #' . $id . ': ' . $e->getMessage());
            Flight::response()->status(500);
            Flight::render('trajets/form', [
                'title' => 'Modifier — ' . $existing['name'],
                'mode' => 'edit',
                'categories' => $this->trajets->getCategories(),
                'trajet' => $input,
                'errors' => [
                    'global' => 'La mise à jour a échoué.',
                ],
            ]);
        }
    }

    public function delete(int $id): void
    {
        if ($id <= 0) {
            $this->renderNotFound('Identifiant de trajet invalide.');
            return;
        }

        $trajet = $this->trajets->findById($id);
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
        } catch (Throwable $e) {
            error_log('TrajetsController::delete error #' . $id . ': ' . $e->getMessage());
            $this->setFlash('error', 'Impossible de supprimer ce trajet.');
        }

        Flight::redirect('/trajets');
    }

    /**
     * @return array<string, mixed>
     */
    private function extractInput(): array
    {
        $data = Flight::request()->data;

        return [
            'category_id' => (int) ($data['category_id'] ?? 0),
            'code' => trim((string) ($data['code'] ?? '')),
            'name' => trim((string) ($data['name'] ?? '')),
            'departure_city' => trim((string) ($data['departure_city'] ?? '')),
            'arrival_city' => trim((string) ($data['arrival_city'] ?? '')),
            'departure_at' => trim((string) ($data['departure_at'] ?? '')),
            'vehicle_plate' => trim((string) ($data['vehicle_plate'] ?? '')),
            'unit_price' => filter_var($data['unit_price'] ?? 0, FILTER_VALIDATE_INT) !== false
                ? (int) $data['unit_price']
                : -1,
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

        if ((int) ($input['category_id'] ?? 0) <= 0) {
            $errors['category_id'] = 'Veuillez choisir une catégorie.';
        }

        $name = (string) ($input['name'] ?? '');
        if ($name === '') {
            $errors['name'] = 'Le libellé du trajet est obligatoire.';
        }

        $departure = (string) ($input['departure_city'] ?? '');
        if ($departure === '') {
            $errors['departure_city'] = 'La ville de départ est obligatoire.';
        }

        $arrival = (string) ($input['arrival_city'] ?? '');
        if ($arrival === '') {
            $errors['arrival_city'] = 'La ville d\'arrivée est obligatoire.';
        } elseif (mb_strtolower($departure) === mb_strtolower($arrival)) {
            $errors['arrival_city'] = 'La ville d\'arrivée doit être différente du départ.';
        }

        $price = (int) ($input['unit_price'] ?? -1);
        if ($price < 0) {
            $errors['unit_price'] = 'Le tarif doit être un entier positif ou nul.';
        }

        $seats = (int) ($input['available_seats'] ?? -1);
        if ($seats < 0) {
            $errors['available_seats'] = 'Le nombre de places doit être positif ou nul.';
        }

        return $errors;
    }

    private function renderNotFound(string $message): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', [
            'title' => 'Introuvable',
            'message' => $message,
        ]);
    }

    private function setFlash(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function consumeFlash(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return is_array($flash) ? $flash : null;
    }
}