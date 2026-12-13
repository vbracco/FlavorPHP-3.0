<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AutoloaderTest extends TestCase
{
    public function testLoadsFrameworkClassesFromSrc(): void
    {
        self::assertTrue(class_exists(\Flavor\Routing\Router::class));
        self::assertTrue(interface_exists(\Flavor\Database\DriverInterface::class));
        self::assertFalse(class_exists('Flavor\\Missing\\Nothing'));
    }

    public function testThe30NamesAreAliases(): void
    {
        self::assertTrue(class_exists('models'));
        self::assertTrue(is_a('models', \Flavor\Database\Model::class, true));
        self::assertTrue(is_a('html', \Flavor\Helper\Html::class, true));
    }

    public function testLoadsApplicationClassesFromApp(): void
    {
        self::assertTrue(class_exists('appcontroller'));
        self::assertSame(\Flavor\Controller\Controller::class, get_parent_class('appcontroller'));
        self::assertTrue(class_exists('utils'));
    }

    public function testIgnoresNamesThatCouldBePaths(): void
    {
        self::assertFalse(class_exists('..\\etc\\passwd'));
    }
}
