<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Voitures;
use App\Utils\CsrfToken;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;

class VoituresController
{
    private Engine $app;

    private Voitures $voitures;

    private Session $session;

    private CsrfToken $csrf;

    public function __construct(Engine $app, SimplePdo $db, Session $session, CsrfToken $csrf)
    {
        $this->app = $app;
        $this->voitures = new Voitures($db);
        $this->session = $session;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        $this->app->render('admin/voitures/index', [
            'title' => 'Gestion des voitures',
            'voitures' => $this->voitures->all(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function show(int|string $id): void
    {
        $id = (int) $id;
        $this->renderShow($id, [], [], [], [], $this->consumeFlash());
    }

    /**
     * @param array<int, array<string, mixed>> $availabilityValues
     * @param array<int, array<string, string>> $availabilityErrors
     * @param array<string, mixed> $newAvailabilityValues
     * @param array<string, string> $newAvailabilityErrors
     * @param array{type: string, message: string}|null $flash
     */
    private function renderShow(
        int $id,
        array $availabilityValues,
        array $availabilityErrors,
        array $newAvailabilityValues,
        array $newAvailabilityErrors,
        ?array $flash
    ): void {
        $voiture = $id > 0 ? $this->voitures->findById($id) : null;
        if ($voiture === null) {
            $this->renderNotFound('Voiture introuvable.');
            return;
        }

        $this->app->render('admin/voitures/show', [
            'title' => 'Voiture — ' . $voiture['numero_immatriculation'],
            'voiture' => $voiture,
            'disponibilites' => $this->voitures->getAvailability($id),
            'csrfToken' => $this->csrf->get(),
            'flash' => $flash,
            'availabilityValues' => $availabilityValues,
            'availabilityErrors' => $availabilityErrors,
            'newAvailabilityValues' => $newAvailabilityValues,
            'newAvailabilityErrors' => $newAvailabilityErrors,
        ]);
    }

    public function createForm(): void
    {
        $this->renderForm('create', [
            'numero_immatriculation' => '',
            'modele' => '',
            'marque' => '',
            'places' => 1,
            'id_statut' => '',
        ], []);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        $input = $this->extractVehicleInput($data);
        $errors = $this->validateVehicle($input);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderForm('create', $input, $errors);
            return;
        }

        try {
            $id = $this->voitures->create($input);
            $this->setFlash('success', 'Voiture créée avec succès.');
            $this->app->redirect('/admin/voitures/' . $id);
        } catch (PDOException $exception) {
            error_log('VoituresController::store error: ' . $exception->getMessage());
            $this->app->response()->status(500);
            $errors['global'] = 'Impossible d’enregistrer la voiture. Vérifiez son immatriculation et sa catégorie.';
            $this->renderForm('create', $input, $errors);
        }
    }

    public function editForm(int|string $id): void
    {
        $id = (int) $id;
        $voiture = $id > 0 ? $this->voitures->findById($id) : null;
        if ($voiture === null) {
            $this->renderNotFound('Voiture introuvable.');
            return;
        }

        $this->renderForm('edit', $voiture, []);
    }

    public function update(int|string $id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        $existing = $id > 0 ? $this->voitures->findById($id) : null;
        if ($existing === null) {
            $this->renderNotFound('Voiture introuvable.');
            return;
        }

        $input = $this->extractVehicleInput($data);
        $errors = $this->validateVehicle($input);
        if ($errors !== []) {
            $this->app->response()->status(422);
            $input['id'] = $id;
            $this->renderForm('edit', $input, $errors);
            return;
        }

        try {
            $this->voitures->update($id, $input);
            $this->setFlash('success', 'Voiture modifiée avec succès.');
            $this->app->redirect('/admin/voitures/' . $id);
        } catch (PDOException $exception) {
            error_log('VoituresController::update error #' . $id . ': ' . $exception->getMessage());
            $this->app->response()->status(500);
            $errors['global'] = 'Impossible de modifier la voiture. Vérifiez son immatriculation et sa catégorie.';
            $input['id'] = $id;
            $this->renderForm('edit', $input, $errors);
        }
    }

    public function deleteConfirm(int|string $id): void
    {
        $id = (int) $id;
        $voiture = $id > 0 ? $this->voitures->findById($id) : null;
        if ($voiture === null) {
            $this->renderNotFound('Voiture introuvable.');
            return;
        }

        $this->app->render('admin/voitures/delete', [
            'title' => 'Supprimer une voiture',
            'voiture' => $voiture,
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

        if ($id <= 0 || !$this->voitures->delete($id)) {
            $this->renderNotFound('Voiture introuvable.');
            return;
        }

        $this->setFlash('success', 'Voiture supprimée.');
        $this->app->redirect('/admin/voitures');
    }

    public function storeAvailability(int|string $id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        if ($id <= 0 || $this->voitures->findById($id) === null) {
            $this->renderNotFound('Voiture introuvable.');
            return;
        }

        $input = $this->extractAvailabilityInput($data);
        $errors = $this->validateAvailability($input);
        $formValues = [
            'date_heure' => $this->stringValue($data['date_heure'] ?? ''),
            'disponible' => $input['disponible'],
        ];
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderShow($id, [], [], $formValues, $errors, null);
            return;
        }

        try {
            $this->voitures->createAvailability($id, $input);
            $this->setFlash('success', 'Créneau de disponibilité ajouté.');
        } catch (PDOException $exception) {
            error_log('VoituresController::storeAvailability error #' . $id . ': ' . $exception->getMessage());
            $this->app->response()->status(422);
            $this->renderShow($id, [], [], $formValues, [
                'date_heure' => 'Ce créneau existe déjà ou n’a pas pu être enregistré.',
            ], null);
            return;
        }
        $this->app->redirect('/admin/voitures/' . $id);
    }

    public function updateAvailability(int|string $id, int|string $availabilityId): void
    {
        $id = (int) $id;
        $availabilityId = (int) $availabilityId;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        if (
            $id <= 0
            || $availabilityId <= 0
            || $this->voitures->findById($id) === null
            || !$this->voitures->hasAvailability($id, $availabilityId)
        ) {
            $this->renderNotFound('Voiture ou créneau introuvable.');
            return;
        }

        $input = $this->extractAvailabilityInput($data);
        $errors = $this->validateAvailability($input);
        $formValues = [
            'date_heure' => $this->stringValue($data['date_heure'] ?? ''),
            'disponible' => $input['disponible'],
        ];
        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->renderShow($id, [$availabilityId => $formValues], [$availabilityId => $errors], [], [], null);
            return;
        }

        try {
            $this->voitures->updateAvailability($id, $availabilityId, $input);
            $this->setFlash('success', 'Disponibilité mise à jour.');
        } catch (PDOException $exception) {
            error_log('VoituresController::updateAvailability error #' . $availabilityId . ': ' . $exception->getMessage());
            $this->app->response()->status(422);
            $this->renderShow($id, [$availabilityId => $formValues], [
                $availabilityId => ['date_heure' => 'Ce créneau existe déjà ou n’a pas pu être modifié.'],
            ], [], [], null);
            return;
        }
        $this->app->redirect('/admin/voitures/' . $id);
    }

    public function deleteAvailability(int|string $id, int|string $availabilityId): void
    {
        $id = (int) $id;
        $availabilityId = (int) $availabilityId;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        if ($id <= 0 || $availabilityId <= 0 || !$this->voitures->deleteAvailability($id, $availabilityId)) {
            $this->renderNotFound('Créneau de disponibilité introuvable.');
            return;
        }

        $this->setFlash('success', 'Créneau de disponibilité supprimé.');
        $this->app->redirect('/admin/voitures/' . $id);
    }

    public function statuses(): void
    {
        $this->renderStatuses([], [], $this->consumeFlash());
    }

    /**
     * @param array<int, string> $priceValues
     * @param array<int, string> $errors
     * @param array{type: string, message: string}|null $flash
     */
    private function renderStatuses(array $priceValues, array $errors, ?array $flash): void
    {
        $this->app->render('admin/voitures/statuses', [
            'title' => 'Catégories et tarifs',
            'statuts' => $this->voitures->getStatuses(),
            'csrfToken' => $this->csrf->get(),
            'flash' => $flash,
            'priceValues' => $priceValues,
            'errors' => $errors,
        ]);
    }

    public function updateStatusPrice(int|string $id): void
    {
        $id = (int) $id;
        $data = $this->app->request()->data->getData();
        if (!$this->csrf->isValid($data['_csrf_token'] ?? null)) {
            $this->renderForbidden();
            return;
        }

        $rawPrice = $this->stringValue($data['prix'] ?? '');
        $price = filter_var($rawPrice, FILTER_VALIDATE_INT);
        if ($id <= 0 || $price === false || $price < 0) {
            $this->app->response()->status(422);
            $this->renderStatuses(
                [$id => $rawPrice],
                [$id => 'Le prix doit être un nombre entier positif ou nul.'],
                null
            );
            return;
        }

        $statusExists = false;
        foreach ($this->voitures->getStatuses() as $status) {
            if ((int) $status['id'] === $id) {
                $statusExists = true;
                break;
            }
        }
        if (!$statusExists) {
            $this->renderNotFound('Catégorie de voiture introuvable.');
            return;
        }

        $this->voitures->updateStatusPrice($id, $price);
        $this->setFlash('success', 'Tarif de la catégorie mis à jour.');
        $this->app->redirect('/admin/statuts');
    }

    /**
     * @param array<string, mixed> $voiture
     * @param array<string, string> $errors
     */
    private function renderForm(string $mode, array $voiture, array $errors): void
    {
        $this->app->render('admin/voitures/form', [
            'title' => $mode === 'create' ? 'Nouvelle voiture' : 'Modifier la voiture',
            'mode' => $mode,
            'voiture' => $voiture,
            'statuts' => $this->voitures->getStatuses(),
            'errors' => $errors,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{numero_immatriculation: string, modele: string, marque: string, places: int, id_statut: int}
     */
    private function extractVehicleInput(array $data): array
    {
        return [
            'numero_immatriculation' => trim($this->stringValue($data['numero_immatriculation'] ?? '')),
            'modele' => trim($this->stringValue($data['modele'] ?? '')),
            'marque' => trim($this->stringValue($data['marque'] ?? '')),
            'places' => filter_var($data['places'] ?? null, FILTER_VALIDATE_INT) !== false
                ? (int) $data['places']
                : 0,
            'id_statut' => filter_var($data['id_statut'] ?? null, FILTER_VALIDATE_INT) !== false
                ? (int) $data['id_statut']
                : 0,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    private function validateVehicle(array $input): array
    {
        $errors = [];
        if ($input['numero_immatriculation'] === '') {
            $errors['numero_immatriculation'] = 'Le numéro d’immatriculation est obligatoire.';
        } elseif (strlen($input['numero_immatriculation']) > 32) {
            $errors['numero_immatriculation'] = 'Le numéro d’immatriculation ne peut pas dépasser 32 caractères.';
        }
        if ($input['modele'] === '') {
            $errors['modele'] = 'Le modèle est obligatoire.';
        } elseif (strlen($input['modele']) > 100) {
            $errors['modele'] = 'Le modèle ne peut pas dépasser 100 caractères.';
        }
        if ($input['marque'] === '') {
            $errors['marque'] = 'La marque est obligatoire.';
        } elseif (strlen($input['marque']) > 100) {
            $errors['marque'] = 'La marque ne peut pas dépasser 100 caractères.';
        }
        if ($input['places'] < 1) {
            $errors['places'] = 'La voiture doit avoir au moins une place.';
        }

        $validStatus = false;
        foreach ($this->voitures->getStatuses() as $status) {
            if ((int) $status['id'] === $input['id_statut']) {
                $validStatus = true;
                break;
            }
        }
        if (!$validStatus) {
            $errors['id_statut'] = 'Veuillez choisir une catégorie valide.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{date_heure: string, disponible: int}
     */
    private function extractAvailabilityInput(array $data): array
    {
        $rawDate = trim($this->stringValue($data['date_heure'] ?? ''));
        $rawDate = str_replace(' ', 'T', $rawDate);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $rawDate);
        $dateErrors = DateTimeImmutable::getLastErrors();
        $validDate = $date !== false
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0));

        $rawStatus = $this->stringValue($data['disponible'] ?? '');

        return [
            'date_heure' => $validDate && $date !== false ? $date->format('Y-m-d H:i:s') : '',
            'disponible' => $rawStatus === '0' ? 0 : ($rawStatus === '1' ? 1 : -1),
        ];
    }

    /**
     * @param array{date_heure: string, disponible: int} $input
     * @return array<string, string>
     */
    private function validateAvailability(array $input): array
    {
        $errors = [];
        if ($input['date_heure'] === '') {
            $errors['date_heure'] = 'La date et l’heure du créneau sont invalides.';
        }
        if (!in_array($input['disponible'], [0, 1], true)) {
            $errors['disponible'] = 'Veuillez indiquer si la voiture est disponible.';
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
