<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CookieTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['HTTPS'], $_COOKIE['user']);
    }

    public function testCookiesAreHttpOnlyAndSameSiteLax(): void
    {
        $options = (new \Flavor\Http\Cookie())->options(100, '/');

        self::assertSame(['expires' => 100, 'path' => '/', 'secure' => false, 'httponly' => true, 'samesite' => 'Lax'], $options);
    }

    public function testCookiesAreSecureOverHttps(): void
    {
        $_SERVER['HTTPS'] = 'on';

        self::assertTrue((new \Flavor\Http\Cookie())->options(100, '/')['secure']);
    }

    public function testSignedCookiesDetectChanges(): void
    {
        if (!defined('Cookie_Secret')) {
            define('Cookie_Secret', str_repeat('k', 40));
        }
        $cookie = new \Flavor\Http\Cookie();
        $signed = hash_hmac('sha256', 'user|42', Cookie_Secret) . '.42';

        $_COOKIE['user'] = $signed;
        self::assertSame('42', $cookie->getSigned('user'));

        $_COOKIE['user'] = substr($signed, 0, -2) . '43';
        self::assertNull($cookie->getSigned('user'));

        $_COOKIE['user'] = '42';
        self::assertNull($cookie->getSigned('user'));
    }

    public function testMissingCookieReadsAsNull(): void
    {
        self::assertNull((new \Flavor\Http\Cookie())->__get('cookieTestMissing'));
    }
}
