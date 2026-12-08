<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\CsrfToken;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CsrfTokenTest extends TestCase
{
    public function testTokenIsStableAndRejectsAnInvalidSubmission(): void
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(16)),
        ]);
        $csrf = new CsrfToken($session);

        $token = $csrf->get();

        $this->assertSame($token, $csrf->get());
        $this->assertTrue($csrf->isValid($token));
        $this->assertFalse($csrf->isValid('not-the-token'));
        $this->assertFalse($csrf->isValid(['unexpected']));
    }
}
