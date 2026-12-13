<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\ClientsController;
use App\Controller\HomeController;
use App\Controller\ReservationsController;
use App\Controller\TrajetsController;
use App\Controller\VoituresController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ManagerMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\ProfileController;
use App\Controller\AdminUsersController;
use App\Controller\AuditController;
use App\Controller\DashboardController;
use App\Controller\DisponibilitesController;
use App\Controller\TrashController;

$router->group('', function (Router $router) use ($config, $app) {
        $router->get('/', [HomeController::class, 'index']);

        // Changement rapide de langue depuis le menu (session + SQLite si connecté)
        $router->get('/language/@lang', function (string $lang) use ($app, $config): void {
            $chosen = ($lang === 'en') ? 'en' : 'fr';
            $session = $app->make(\flight\Session::class);
            $session->set('lang', $chosen);

            $authUser = $session->get('user');
            if (is_array($authUser) && isset($authUser['id']) && DatabaseFactory::isEnabled($config)) {
                $db = $app->make(\flight\database\SimplePdo::class);
                $stmt = $db->prepare(
                    "INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
                     VALUES (:uid, :lang, 1, datetime('now'))
                     ON CONFLICT(user_id) DO UPDATE SET
                         language = excluded.language,
                         updated_at = datetime('now')"
                );
                $stmt->execute([
                    ':uid' => (int) $authUser['id'],
                    ':lang' => $chosen,
                ]);
            }

            $redirectTo = '/';
            if (isset($_SERVER['HTTP_REFERER'])) {
                $refPath = parse_url((string) $_SERVER['HTTP_REFERER'], PHP_URL_PATH);
                $refQuery = parse_url((string) $_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
                if (is_string($refPath) && $refPath !== '' && strpos($refPath, '/language/') !== 0) {
                    $redirectTo = $refPath . (is_string($refQuery) && $refQuery !== '' ? '?' . $refQuery : '');
                }
            }
            $app->redirect($redirectTo);
        });

    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/test-db', function () use ($app, $config): void {
            $db = DatabaseFactory::create($config);
            $users = $db->fetchAll('SELECT id FROM users');
            $app->json([
                'connexion' => 'ok',
                'users' => count($users),
            ]);
        });

        // Authentification
        $router->get('/register', [AuthController::class, 'showRegister']);
        $router->post('/register', [AuthController::class, 'register']);
        $router->get('/login', [AuthController::class, 'showLogin']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->get('/logout', [AuthController::class, 'logout']);
        $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
        $router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
        $router->get('/reset-password', [AuthController::class, 'showResetPassword']);
        $router->post('/reset-password', [AuthController::class, 'resetPassword']);
        $router->get('/verify-email', [AuthController::class, 'verifyEmail']);

        // Consultation publique des trajets et tarifs (Visiteur + tous les rôles)
        $router->get('/trajets', [TrajetsController::class, 'index']);
        $router->get('/trajets/@id:[0-9]+', [TrajetsController::class, 'show']);

        // Routes réservées aux utilisateurs connectés (utilisateur, gestionnaire, administrateur)
        $router->group('', function (Router $router) {
            // Clients : lister, consulter et créer
            $router->get('/clients', [ClientsController::class, 'index']);
            $router->get('/clients/create', [ClientsController::class, 'createForm']);
            $router->post('/clients', [ClientsController::class, 'store']);
            $router->get('/clients/@id:[0-9]+', [ClientsController::class, 'show']);

            // Réservations : lister, choisir créneau/sièges et créer
            $router->get('/reservations', [ReservationsController::class, 'index']);
            $router->get('/reservations/create', [ReservationsController::class, 'createForm']);
            $router->post('/reservations/select-seats', [ReservationsController::class, 'selectSeats']);
            $router->post('/reservations', [ReservationsController::class, 'store']);
            $router->get('/reservations/@id:[0-9]+', [ReservationsController::class, 'show']);
            $router->post('/reservations/@id:[0-9]+/lines', [ReservationsController::class, 'addLine']);

            // Profil utilisateur
            $router->get('/profile', [ProfileController::class, 'index']);
            $router->post('/profile', [ProfileController::class, 'updateInfo']);
            $router->post('/profile/password', [ProfileController::class, 'updatePassword']);
            $router->post('/profile/preferences', [ProfileController::class, 'updatePreferences']);
            $router->post('/resend-verification', [AuthController::class, 'resendVerification']);

        }, [AuthMiddleware::class]);

        // Routes réservées au gestionnaire et à l'administrateur
        $router->group('', function (Router $router) {
            // Clients : modifier et supprimer
            $router->get('/clients/@id:[0-9]+/edit', [ClientsController::class, 'editForm']);
            $router->post('/clients/@id:[0-9]+', [ClientsController::class, 'update']);
            $router->get('/clients/@id:[0-9]+/delete', [ClientsController::class, 'deleteConfirm']);
            $router->post('/clients/@id:[0-9]+/delete', [ClientsController::class, 'delete']);
            // Tableau de bord (Gestionnaire / Admin)
            $router->get('/dashboard', [DashboardController::class, 'index']);

            // Créneaux des voitures (remettre disponible après voyage)
            $router->get('/disponibilites', [DisponibilitesController::class, 'index']);
            $router->post('/disponibilites/@id:[0-9]+/remettre-disponible', [DisponibilitesController::class, 'markAvailable']);

            // Corbeille et restauration
            $router->get('/corbeille', [TrashController::class, 'index']);
            $router->post('/corbeille/reservations/@id:[0-9]+/restore', [TrashController::class, 'restoreOrder']);
            $router->post('/corbeille/clients/@id:[0-9]+/restore', [TrashController::class, 'restoreCustomer']);

            // Trajets : créer, modifier et supprimer
            $router->get('/trajets/create', [TrajetsController::class, 'createForm']);
            $router->post('/trajets', [TrajetsController::class, 'store']);
            $router->get('/trajets/@id:[0-9]+/edit', [TrajetsController::class, 'editForm']);
            $router->post('/trajets/@id:[0-9]+', [TrajetsController::class, 'update']);
            $router->get('/trajets/@id:[0-9]+/delete', [TrajetsController::class, 'deleteConfirm']);
            $router->post('/trajets/@id:[0-9]+/delete', [TrajetsController::class, 'delete']);

            // Réservations : changement de statut et annulation
            $router->post('/reservations/@id:[0-9]+/status', [ReservationsController::class, 'updateStatus']);
            $router->post('/reservations/@id:[0-9]+/delete', [ReservationsController::class, 'softDelete']);

        }, [AuthMiddleware::class, ManagerMiddleware::class]);

        // Routes réservées à l'administrateur uniquement
        $router->group('/admin', function (Router $router) {
            $router->get('', [VoituresController::class, 'index']);
            $router->get('/voitures', [VoituresController::class, 'index']);
            $router->get('/voitures/create', [VoituresController::class, 'createForm']);
            $router->post('/voitures', [VoituresController::class, 'store']);
            $router->get('/voitures/@id:[0-9]+', [VoituresController::class, 'show']);
            $router->get('/voitures/@id:[0-9]+/edit', [VoituresController::class, 'editForm']);
            $router->post('/voitures/@id:[0-9]+', [VoituresController::class, 'update']);
            $router->get('/voitures/@id:[0-9]+/delete', [VoituresController::class, 'deleteConfirm']);
            $router->post('/voitures/@id:[0-9]+/delete', [VoituresController::class, 'delete']);
            $router->post('/voitures/@id:[0-9]+/disponibilites', [VoituresController::class, 'storeAvailability']);
            $router->post('/voitures/@id:[0-9]+/disponibilites/@availabilityId:[0-9]+', [VoituresController::class, 'updateAvailability']);
            $router->post('/voitures/@id:[0-9]+/disponibilites/@availabilityId:[0-9]+/delete', [VoituresController::class, 'deleteAvailability']);
            $router->get('/statuts', [VoituresController::class, 'statuses']);
            $router->post('/statuts/@id:[0-9]+', [VoituresController::class, 'updateStatusPrice']);
            $router->get('/utilisateurs', [AdminUsersController::class, 'index']);
            $router->post('/utilisateurs', [AdminUsersController::class, 'store']);
            $router->post('/utilisateurs/@id:[0-9]+/role', [AdminUsersController::class, 'updateRole']);
            $router->post('/disponibilites/@id:[0-9]+/toggle', [DisponibilitesController::class, 'toggleAdmin']);
            $router->get('/journal', [AuditController::class, 'index']);
            $router->post('/reservations/@id:[0-9]+/force-delete', [ReservationsController::class, 'forceDelete']);
        }, [AuthMiddleware::class, AdminMiddleware::class]);

    }
}, [SecurityHeadersMiddleware::class]);