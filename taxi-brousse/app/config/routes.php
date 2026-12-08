<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\TrajetsController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config, $app) {
    $router->get('/', [HomeController::class, 'index']);

    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/test-db', function () use ($app): void {
            $users = $app->db()->fetchAll('SELECT id FROM users');
            $app->json([
                'connexion' => 'ok',
                'users' => count($users),
            ]);
        });

        // Routes des trajets
        $router->get('/trajets', [TrajetsController::class, 'index']);
        $router->get('/trajets/create', [TrajetsController::class, 'createForm']);
        $router->post('/trajets', [TrajetsController::class, 'store']);
        $router->get('/trajets/@id:[0-9]+', [TrajetsController::class, 'show']);
        $router->get('/trajets/@id:[0-9]+/edit', [TrajetsController::class, 'editForm']);
        $router->post('/trajets/@id:[0-9]+', [TrajetsController::class, 'update']);
        $router->post('/trajets/@id:[0-9]+/delete', [TrajetsController::class, 'delete']);

        // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);