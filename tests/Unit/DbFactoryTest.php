<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DbFactoryTest extends TestCase
{
    public function testRejectsEnginesWithoutADriver(): void
    {
        $this->expectExceptionMessage('Invalid parameter for Data Base Strategy');
        new \Flavor\Database\Database('pgsql');
    }

    public function testConnectionErrorsAreThrownNotPrinted(): void
    {
        $this->expectException(\Throwable::class);
        $this->expectOutputString('');
        $db = new \Flavor\Database\Database('mysqli');
        $db->query('SELECT FROM');
    }

    public function testConnectionCharsetIsValidated(): void
    {
        self::assertSame('utf8mb4', \Flavor\Database\Database::charset());
    }

    public function testPdoConnectionErrorsHideTheDsn(): void
    {
        try {
            new \Flavor\Database\PdoDriver('mysql:host=127.0.0.1;port=1;dbname=secretdb', 'user', 'hunter2');
            self::fail('Connected to port 1');
        } catch (\Exception $e) {
            self::assertStringContainsString('could not connect', $e->getMessage());
            self::assertStringNotContainsString('hunter2', $e->getMessage());
            self::assertStringNotContainsString('secretdb', $e->getMessage());
        }
    }
}
