<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ControllerCsrfTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_METHOD'], $_SERVER['HTTP_X_CSRF_TOKEN'], $_POST['_csrf_token'], $_COOKIE[session_name()]);
    }

    public function testSafeMethodsNeedNoToken(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        self::assertTrue((new \sample_controller())->csrfCheck());
    }

    public function testPostNeedsTheSessionToken(): void
    {
        $controller = new \sample_controller();
        $_SERVER['REQUEST_METHOD'] = 'POST';

        self::assertFalse($controller->csrfCheck());

        $_POST['_csrf_token'] = 'wrong';
        self::assertFalse($controller->csrfCheck());

        $_POST['_csrf_token'] = \Flavor\Http\Session::getInstance()->csrfToken();
        self::assertTrue($controller->csrfCheck());
    }

    public function testTheTokenCanComeInAHeader(): void
    {
        $controller = new \sample_controller();
        $_SERVER['REQUEST_METHOD'] = 'DELETE';
        $_SERVER['HTTP_X_CSRF_TOKEN'] = \Flavor\Http\Session::getInstance()->csrfToken();

        self::assertTrue($controller->csrfCheck());
    }

    public function testTheTokenIsNotPartOfTheFormData(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['_csrf_token'] = \Flavor\Http\Session::getInstance()->csrfToken();
        $_POST['title'] = 'Hola';

        self::assertSame(['title' => 'Hola'], (new \sample_controller())->data);
        unset($_POST['title']);
    }

    public function testRestRequestsWithoutTheSessionCookieNeedNoToken(): void
    {
        $controller = new \sample_api_controller();
        $_SERVER['REQUEST_METHOD'] = 'POST';

        self::assertTrue($controller->csrfCheck());

        $_COOKIE[session_name()] = 'abc';
        self::assertFalse($controller->csrfCheck());
    }
}
