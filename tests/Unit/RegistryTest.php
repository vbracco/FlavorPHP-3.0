<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class RegistryTest extends TestCase
{
    public function testIsASingleton(): void
    {
        self::assertSame(\Flavor\Support\Registry::getInstance(), \Flavor\Support\Registry::getInstance());
    }

    public function testStoresAndReadsValuesAsPropertiesAndArrayKeys(): void
    {
        $registry = \Flavor\Support\Registry::getInstance();
        $registry->registryTestValue = 'abc';

        self::assertSame('abc', $registry->registryTestValue);
        self::assertSame('abc', $registry['registryTestValue']);
        self::assertTrue(isset($registry['registryTestValue']));
    }

    public function testUnknownKeyReadsAsNull(): void
    {
        $registry = \Flavor\Support\Registry::getInstance();

        self::assertNull($registry->registryTestMissing);
        self::assertNull($registry['registryTestMissing']);
    }

    public function testRefusesToOverwriteAKey(): void
    {
        $registry = \Flavor\Support\Registry::getInstance();
        $registry['registryTestOnce'] = 1;

        $this->expectException(\Exception::class);
        $registry['registryTestOnce'] = 2;
    }

    public function testModifyChangesAnExistingKey(): void
    {
        $registry = \Flavor\Support\Registry::getInstance();
        $registry->registryTestModify = 1;
        $registry->modify('registryTestModify', 2);

        self::assertSame(2, $registry->registryTestModify);
    }

    public function testRemoveDeletesAKey(): void
    {
        $registry = \Flavor\Support\Registry::getInstance();
        $registry->registryTestRemove = 1;
        $registry->remove('registryTestRemove');

        self::assertNull($registry->registryTestRemove);
    }
}
