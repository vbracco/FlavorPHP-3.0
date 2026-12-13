<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CorsTest extends TestCase
{
    public function testSendsNothingUnlessTheOriginIsAllowed(): void
    {
        $controller = new \sample_api_controller();

        self::assertSame([], $controller->corsFor('https://evil.example', []));
        self::assertSame([], $controller->corsFor('https://evil.example', ['https://app.example']));
        self::assertSame([], $controller->corsFor('', ['*']));
    }

    public function testEchoesAnAllowedOrigin(): void
    {
        $headers = (new \sample_api_controller())->corsFor('https://app.example', ['https://app.example']);

        self::assertContains('Access-Control-Allow-Origin: https://app.example', $headers);
        self::assertContains('Vary: Origin', $headers);
        self::assertContains('Access-Control-Allow-Methods: GET, POST, PUT, DELETE', $headers);
    }

    public function testWildcard(): void
    {
        $headers = (new \sample_api_controller())->corsFor('https://any.example', ['*']);

        self::assertSame('Access-Control-Allow-Origin: *', $headers[0]);
    }
}
