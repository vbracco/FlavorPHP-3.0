<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use Flavor\Container\Container;
use Flavor\Container\ContainerException;
use Flavor\Container\NotFoundException;
use PHPUnit\Framework\TestCase;

final class ContainerTest extends TestCase
{
    public function testSharesFactoriesAndValues(): void
    {
        $container = new Container();
        $calls = 0;
        $container->share('clock', function () use (&$calls) {
            $calls++;
            return new \ArrayObject();
        });
        $container->set('path', '/blog/');

        self::assertSame($container->get('clock'), $container->get('clock'));
        self::assertSame(1, $calls);
        self::assertSame('/blog/', $container->get('path'));
        self::assertSame($container, $container->get(Container::class));
    }

    public function testAutowiresConstructorsByType(): void
    {
        $container = new Container();
        $container->set('path', '/');

        $ajax = $container->get(\Flavor\Helper\Ajax::class);

        self::assertSame('/x', $ajax->getPath('x'));
        self::assertSame($ajax, $container->get(\Flavor\Helper\Ajax::class));
        self::assertNotSame($ajax, $container->make(\Flavor\Helper\Ajax::class));
    }

    public function testAliases(): void
    {
        $container = new Container();
        $container->set('db', null);
        $container->alias('database', 'db');

        self::assertTrue($container->has('database'));
        self::assertNull($container->get('database'));
    }

    public function testMissingEntries(): void
    {
        $container = new Container();

        self::assertFalse($container->has('nothing'));
        $this->expectException(NotFoundException::class);
        $container->get('nothing');
    }

    public function testCircularFactoriesAreReported(): void
    {
        $container = new Container();
        $container->share('a', fn (Container $c) => $c->get('b'));
        $container->share('b', fn (Container $c) => $c->get('a'));

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('Circular dependency');
        $container->get('a');
    }

    public function testUnresolvableArguments(): void
    {
        $this->expectException(ContainerException::class);
        (new Container())->make(\Flavor\I18n\PluralExpression::class);
    }
}
