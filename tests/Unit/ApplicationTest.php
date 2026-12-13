<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use Flavor\Container\Container;
use Flavor\Helper\Html;
use Flavor\Http\Session;
use Flavor\Support\Registry;
use PHPUnit\Framework\TestCase;

final class ApplicationTest extends TestCase
{
    public function testWiresTheFrameworkServices(): void
    {
        $container = Container::getDefault();

        self::assertSame('/', $container->get('path'));
        self::assertNull($container->get('db'));
        self::assertInstanceOf(\appviews::class, $container->get('views'));
        self::assertSame($container->get(Html::class), $container->get('html'));
        self::assertSame([], $container->get(Registry::class)->validateErrors);
    }

    public function testGetInstanceReturnsTheInjectedService(): void
    {
        $container = Container::getDefault();

        self::assertSame($container->get(Html::class), Html::getInstance());
        self::assertSame($container->get(Session::class), Session::getInstance());
        self::assertSame($container->get(Registry::class), Registry::getInstance());
    }

    public function testTheRegistryFallsBackToServices(): void
    {
        $registry = Container::getDefault()->get(Registry::class);

        self::assertSame(Container::getDefault()->get(Session::class), $registry->session);
        self::assertSame('/', $registry['path']);
        self::assertNull($registry->Unknown_Class_Name);
    }
}
