<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class ManagerMiddleware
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
        if (
            !$user
            || !isset($user['role'])
            || !in_array($user['role'], ['gestionnaire', 'administrateur'], true)
        ) {
            $this->app->halt(403, 'Accès interdit : rôle gestionnaire ou administrateur requis.');
            return false;
        }
        return true;
    }
}

