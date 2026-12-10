<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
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
        if (!$this->session->get('user')) {
            $this->app->redirect('/login');
            return false;
        }
        return true;
    }
}