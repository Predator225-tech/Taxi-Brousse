<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\VoituresController;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class VoituresControllerTest extends TestCase
{
    public function testStoreRejectsInvalidSeatCount(): void
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(16)),
        ]);
        $csrf = new CsrfToken($session);
        $token = $csrf->get();

        $request = new Request();
        $request->data = new Collection([
            '_csrf_token' => $token,
            'numero_immatriculation' => '1234 TAA',
            'modele' => 'Sprinter',
            'marque' => 'Mercedes',
            'places' => '0',
            'id_statut' => '1',
        ]);

        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['status'])
            ->getMock();
        $response->expects($this->once())
            ->method('status')
            ->with(422);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'response'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'admin/voitures/form',
                $this->callback(static function (array $data): bool {
                    return $data['mode'] === 'create'
                        && $data['errors']['places'] === 'La voiture doit avoir au moins une place.';
                })
            );

        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            "CREATE TABLE status_voiture (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prix INTEGER NOT NULL
            );
            INSERT INTO status_voiture (id, nom, prix) VALUES (1, 'Premium', 0);
            CREATE TABLE voitures (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                numero_immatriculation TEXT NOT NULL UNIQUE,
                modele TEXT NOT NULL,
                marque TEXT NOT NULL,
                places INTEGER NOT NULL,
                id_statut INTEGER NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE disponibilite_voiture (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_voiture INTEGER NOT NULL,
                date_heure TEXT NOT NULL,
                disponible INTEGER NOT NULL
            )"
        );

        $controller = new VoituresController($app, $db, $session, $csrf);
        $controller->store();
    }
}
