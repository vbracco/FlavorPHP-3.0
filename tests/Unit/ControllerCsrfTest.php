<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use Flavor\Http\HttpException;
use Flavor\Http\Request;
use Flavor\Http\Session;
use PHPUnit\Framework\TestCase;

final class ControllerCsrfTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_METHOD'], $_SERVER['HTTP_X_CSRF_TOKEN'], $_POST['_csrf_token'], $_POST['title'], $_COOKIE[session_name()]);
    }

    private static function token(): string
    {
        return Session::getInstance()->csrfToken();
    }

    public function testSafeMethodsNeedNoToken(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        self::assertTrue((new \sample_controller())->csrfCheck());
    }

    public function testPostNeedsTheSessionToken(): void
    {
        $controller = new \sample_controller();

        $controller->request = new Request('POST');
        self::assertFalse($controller->csrfCheck());

        $controller->request = new Request('POST', '', [], ['_csrf_token' => 'wrong']);
        self::assertFalse($controller->csrfCheck());

        $controller->request = new Request('POST', '', [], ['_csrf_token' => self::token()]);
        self::assertTrue($controller->csrfCheck());
    }

    public function testTheTokenCanComeInAHeader(): void
    {
        $controller = new \sample_controller();
        $controller->request = new Request('DELETE', '', [], null, ['X-CSRF-Token' => self::token()]);

        self::assertTrue($controller->csrfCheck());
    }

    public function testAPostWithoutTokenIsRejectedWith403(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';

        try {
            new \sample_controller();
            self::fail('The controller accepted a POST without token');
        } catch (HttpException $e) {
            self::assertSame(403, $e->getStatusCode());
        }
    }

    public function testTheTokenIsNotPartOfTheFormData(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['_csrf_token'] = self::token();
        $_POST['title'] = 'Hola';

        self::assertSame(['title' => 'Hola'], (new \sample_controller())->data);
    }

    public function testRestRequestsWithoutTheSessionCookieNeedNoToken(): void
    {
        $controller = new \sample_api_controller();

        $controller->request = new Request('POST');
        self::assertTrue($controller->csrfCheck());

        $controller->request = new Request('POST', '', [], null, [], [session_name() => 'abc']);
        self::assertFalse($controller->csrfCheck());
    }
}
