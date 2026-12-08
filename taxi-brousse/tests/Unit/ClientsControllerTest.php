<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ClientsController;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ClientsControllerTest extends TestCase
{
    public function testStoreRejectsAnEmptyNameWithAValidCsrfToken(): void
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
            'full_name' => '   ',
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
                'clients/form',
                $this->callback(static function (array $data): bool {
                    return $data['mode'] === 'create'
                        && $data['errors']['full_name'] === 'Le nom complet est obligatoire.';
                })
            );

        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                phone TEXT,
                cin_or_id TEXT,
                address TEXT,
                is_deleted INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );

        $controller = new ClientsController($app, $db, $session, $csrf);
        $controller->store();
    }
}
