<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testRegistrationShowsEmailErrorAndPreservesNonSecretValues(): void
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(16)),
        ]);
        $csrf = new CsrfToken($session);
        $request = new Request();
        $request->data = new Collection([
            '_csrf_token' => $csrf->get(),
            'full_name' => 'Rakoto Jean',
            'email' => 'not-an-email',
            'phone' => '0340000000',
            'cin_or_id' => '101234567890',
            'address' => 'Analakely',
            'password' => 'MotDePasse123',
        ]);

        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['status'])
            ->getMock();
        $response->expects($this->once())->method('status')->with(422);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'response'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/register',
                $this->callback(static function (array $data): bool {
                    return $data['errors']['email'] === 'Veuillez saisir une adresse email valide (254 caractères maximum).'
                        && $data['values']['full_name'] === 'Rakoto Jean'
                        && $data['values']['phone'] === '0340000000';
                })
            );

        $controller = new AuthController($app, new SimplePdo('sqlite::memory:'), $session, $csrf);
        $controller->register();
    }
}
