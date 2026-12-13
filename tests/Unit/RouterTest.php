<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    /** @return iterable<string, array{string, bool}> */
    public static function actions(): iterable
    {
        yield 'index' => ['index', true];
        yield 'own public action' => ['show', true];
        yield 'framework render' => ['render', false];
        yield 'framework redirect' => ['redirect', false];
        yield 'framework renderTheme' => ['renderTheme', false];
        yield 'framework fetchTheme' => ['fetchTheme', false];
        yield 'framework beforeRender' => ['beforeRender', false];
        yield 'framework isAjax' => ['isAjax', false];
        yield 'constructor' => ['__construct', false];
        yield 'static method' => ['helper', false];
        yield 'underscore name' => ['_hidden', false];
        yield 'protected method' => ['secret', false];
        yield 'unknown method' => ['missing', false];
        yield 'invalid characters' => ['show.php', false];
    }

    #[DataProvider('actions')]
    public function testOnlyTheApplicationsOwnPublicMethodsAreActions(string $action, bool $allowed): void
    {
        self::assertSame($allowed, (\Flavor\Container\Container::getDefault()->make(\Flavor\Routing\Router::class))->isAction('sample_controller', $action));
    }

    public function testRestfulControllersExposeOnlyIndex(): void
    {
        $router = \Flavor\Container\Container::getDefault()->make(\Flavor\Routing\Router::class);

        self::assertTrue($router->isAction('sample_api_controller', 'index'));
        self::assertFalse($router->isAction('sample_api_controller', 'get'));
        self::assertFalse($router->isAction('sample_api_controller', 'response'));
    }
}
