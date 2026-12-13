<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use Flavor\Container\Container;
use Flavor\Http\HttpException;
use Flavor\Http\Middleware\ErrorResponses;
use Flavor\Http\Middleware\Pipeline;
use Flavor\Http\Middleware\SecurityHeaders;
use Flavor\Http\Request;
use Flavor\Http\Response;
use Flavor\Routing\Router;
use PHPUnit\Framework\TestCase;

final class RoutingTest extends TestCase
{
    private function router(): Router
    {
        return Container::getDefault()->make(Router::class, ['controllersDir' => dirname(__DIR__) . '/Fixtures/controllers']);
    }

    private function app(Router $router): Pipeline
    {
        return new Pipeline([new SecurityHeaders(), new ErrorResponses()], $router);
    }

    public function testConventionalUrls(): void
    {
        $router = $this->router();

        self::assertSame('index:', $router->handle(new Request('GET', 'hello'))->getBody());
        self::assertSame('index:42', $router->handle(new Request('GET', 'hello/42'))->getBody());
        self::assertSame('{"id":"9"}', $router->handle(new Request('GET', 'hello/show/9'))->getBody());
    }

    public function testRedirectStopsTheAction(): void
    {
        $response = $this->router()->handle(new Request('GET', 'hello/go'));

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/hello/index/', $response->getHeaderLine('Location'));
        self::assertSame('', $response->getBody());
    }

    public function testDeclaredRoutesWithParameters(): void
    {
        $router = $this->router();
        $router->get('saludo/{name}/{lang:[a-z]{2}}', 'hello@greet');
        $router->get('ping/{n:\d+}', fn (Request $request, string $n) => Response::text('pong ' . $n . ' ' . $request->getAttribute('n')));

        self::assertSame('hola ana es', $router->handle(new Request('GET', 'saludo/ana/es'))->getBody());
        self::assertSame('pong 3 3', $router->handle(new Request('GET', 'ping/3'))->getBody());
        self::assertSame('pong 3 3', $router->handle(new Request('HEAD', 'ping/3'))->getBody());
    }

    public function testWrongMethodIs405(): void
    {
        $router = $this->router();
        $router->post('posts', 'hello@index');

        $response = $this->app($router)->handle(new Request('GET', 'posts'));

        self::assertSame(405, $response->getStatusCode());
        self::assertSame('POST', $response->getHeaderLine('Allow'));
    }

    public function testUnknownPagesAre404(): void
    {
        $router = $this->router();

        foreach (['nothing', 'hello/missing', 'hello/redirect', 'hello/_hidden'] as $path) {
            try {
                $router->handle(new Request('GET', $path));
                self::fail($path . ' was found');
            } catch (HttpException $e) {
                self::assertSame(404, $e->getStatusCode(), $path);
            }
        }
        self::assertSame(404, $this->app($router)->handle(new Request('GET', 'nothing'))->getStatusCode());
    }

    public function testErrorsHideTheirDetailsAndAddSecurityHeaders(): void
    {
        $previous = ini_set('error_log', '/dev/null');
        $response = $this->app($this->router())->handle(new Request('GET', 'hello/fail'));
        ini_set('error_log', (string) $previous);

        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('hunter2', $response->getBody());
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('SAMEORIGIN', $response->getHeaderLine('X-Frame-Options'));
    }

    public function testInvalidRoutesAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->router()->get('x', 'not a handler');
    }
}
