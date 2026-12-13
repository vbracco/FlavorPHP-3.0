<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DebugTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_GET['debug'], $_GET['q']);
    }

    public function testNeverShowsServerVariables(): void
    {
        $_GET['debug'] = 'server,get';

        self::assertSame(['GET'], \Flavor\Debug::getInstance()->getRequestedData());
    }

    public function testEscapesTheValuesItShows(): void
    {
        $_GET['debug'] = 'get';
        $_GET['q'] = '<script>alert(1)</script>';

        $output = (new \Flavor\Debug())->show();

        self::assertStringNotContainsString('<script>', $output);
        self::assertStringContainsString('&lt;script&gt;', $output);
    }
}
