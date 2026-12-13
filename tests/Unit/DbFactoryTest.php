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
}
