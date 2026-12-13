<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    public function testCsrfTokenIsRandomAndStable(): void
    {
        $session = \Flavor\Http\Session::getInstance();
        $token = $session->csrfToken();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        self::assertSame($token, $session->csrfToken());
    }

    public function testValidatesTheToken(): void
    {
        $session = \Flavor\Http\Session::getInstance();
        $token = $session->csrfToken();

        self::assertTrue($session->isValidCsrfToken($token));
        self::assertFalse($session->isValidCsrfToken('x' . substr($token, 1)));
        self::assertFalse($session->isValidCsrfToken(''));
        self::assertFalse($session->isValidCsrfToken(null));
        self::assertFalse($session->isValidCsrfToken([$token]));
    }

    public function testRegenerateRenewsTheToken(): void
    {
        $session = \Flavor\Http\Session::getInstance();
        $before = $session->csrfToken();

        $session->regenerate();

        self::assertNotSame($before, $session->csrfToken());
    }

    public function testMissingKeysReadAsNull(): void
    {
        $session = \Flavor\Http\Session::getInstance();

        self::assertNull($session->sessionTestMissing);
        self::assertNull($session['sessionTestMissing']);
    }
}
