<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

final class CsrfToken
{
    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function get(): string
    {
        $token = $this->session->get('_csrf_token');
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $token = bin2hex(random_bytes(32));
        $this->session->set('_csrf_token', $token);

        return $token;
    }

    public function isValid(mixed $submitted): bool
    {
        $stored = $this->session->get('_csrf_token');

        return is_string($stored)
            && is_string($submitted)
            && $submitted !== ''
            && hash_equals($stored, $submitted);
    }
}
