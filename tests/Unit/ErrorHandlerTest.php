<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ErrorHandlerTest extends TestCase
{
    public function testProductionPagesHideTheDetails(): void
    {
        self::assertFalse(\Flavor\ErrorHandler::isDebug());

        $html = \Flavor\ErrorHandler::render(new \RuntimeException('SQL error 1064: SELECT * FROM users'));

        self::assertStringContainsString('500 Internal Server Error', $html);
        self::assertStringNotContainsString('SQL error', $html);
        self::assertStringNotContainsString(__FILE__, $html);
    }
}
