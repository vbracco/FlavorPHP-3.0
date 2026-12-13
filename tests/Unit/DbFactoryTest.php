<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DbFactoryTest extends TestCase
{
    public function testRejectsEnginesWithoutADriver(): void
    {
        $this->expectExceptionMessage('Invalid parameter for Data Base Strategy');
        new \dbFactory('pgsql');
    }
}
