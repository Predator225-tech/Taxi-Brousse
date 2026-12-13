<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\CsrfToken;
use flight\Engine;
use flight\database\SimplePdo;
use PDO;

class DisponibilitesController
{
    private Engine $app;
    private SimplePdo $db;
    private CsrfToken $csrf;

    public function __construct(Engine $app, SimplePdo $db, CsrfToken $csrf)
    {
        $this->app = $app;
        $this->db = $db;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        $slots = $this->db->query(
            'SELECT dv.id, dv.date_heure, dv.disponible,
                    v.numero_immatriculation, v.marque, v.modele, v.places,
                    s.nom AS statut_nom
             FROM disponibilite_voiture dv
             INNER JOIN voitures v ON v.id = dv.id_voiture
             INNER JOIN status_voiture s ON s.id = v.id_statut
             ORDER BY dv.date_heure DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('disponibilites/index', [
            'slots' => $slots,
            'csrfToken' => $this->csrf->get(),
        ]);
    }

    /**
     * Gestionnaire / Admin : remettre une voiture disponible après le voyage.
     */
    public function markAvailable($id): void
    {
        $slotId = (int) $id;
        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        if ($slotId > 0) {
            $stmt = $this->db->prepare('UPDATE disponibilite_voiture SET disponible = 1 WHERE id = :id');
            $stmt->execute([':id' => $slotId]);
        }

        $this->app->redirect('/disponibilites');
    }

    /**
     * Administrateur uniquement : valider (1) ou rendre indisponible (0) un créneau.
     */
    public function toggleAdmin($id): void
    {
        $slotId = (int) $id;
        $data = $this->app->request()->data;
        $token = isset($data['_csrf_token']) ? (string) $data['_csrf_token'] : null;
        if (!$this->csrf->isValid($token)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        if ($slotId > 0) {
            $stmt = $this->db->prepare(
                'UPDATE disponibilite_voiture SET disponible = CASE WHEN disponible = 1 THEN 0 ELSE 1 END WHERE id = :id'
            );
            $stmt->execute([':id' => $slotId]);
        }

        $this->app->redirect('/disponibilites');
    }
}

