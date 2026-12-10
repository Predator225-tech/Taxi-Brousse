<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AdminMiddleware
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function before(array $params): bool
    {
        $user = $this->session->get('user');
        if (!$user || !isset($user['role']) || $user['role'] !== 'administrateur') {
            $this->app->halt(403, 'Accès interdit : rôle administrateur requis.');
            return false;
        }
        return true;
    }
}