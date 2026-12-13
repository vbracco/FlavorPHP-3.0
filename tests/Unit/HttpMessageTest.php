<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use Flavor\Http\Request;
use Flavor\Http\Response;
use PHPUnit\Framework\TestCase;

final class HttpMessageTest extends TestCase
{
    private array $server;
    private array $get;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->get = $_GET;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_GET = $this->get;
    }

    public function testRequestFromTheRewriteParameter(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'get';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        $_GET = ['url' => '/posts//edit/3/', 'page' => '2'];

        $request = Request::fromGlobals('/');

        self::assertSame('GET', $request->getMethod());
        self::assertSame('posts/edit/3', $request->getPath());
        self::assertSame(['page' => '2'], $request->getQueryParams());
        self::assertTrue($request->isAjax());
        self::assertSame('XMLHttpRequest', $request->getHeaderLine('x-requested-with'));
    }

    public function testRequestFromTheUriWithoutTheBasePath(): void
    {
        $_GET = [];
        $_SERVER['REQUEST_URI'] = '/blog/posts/show/7?x=1';

        self::assertSame('posts/show/7', Request::fromGlobals('/blog/')->getPath());
        self::assertSame('blog/posts/show/7', Request::fromGlobals('/')->getPath());
    }

    public function testRequestsDoNotChange(): void
    {
        $request = new Request('GET', 'a');
        $copy = $request->withAttribute('id', '5')->withMethod('post');

        self::assertNull($request->getAttribute('id'));
        self::assertSame('5', $copy->getAttribute('id'));
        self::assertSame('POST', $copy->getMethod());
        self::assertSame('GET', $request->getMethod());
        self::assertFalse($copy->isSafe());
    }

    public function testResponses(): void
    {
        $response = Response::json(['a' => 'ñ/'], 201)->withAddedHeader('Vary', 'Origin')->withAddedHeader('vary', 'Accept');

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Created', $response->getReasonPhrase());
        self::assertSame('{"a":"ñ/"}', $response->getBody());
        self::assertSame('application/json', $response->getHeaderLine('content-type'));
        self::assertSame('Origin, Accept', $response->getHeaderLine('Vary'));
    }

    public function testRedirectsCannotInjectHeaders(): void
    {
        $response = Response::redirect("/home\r\nSet-Cookie: x=1");

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/homeSet-Cookie: x=1', $response->getHeaderLine('Location'));
    }

    public function testInvalidHeadersAndStatusesAreRejected(): void
    {
        foreach ([fn () => (new Response())->withHeader('X-A', "a\nb"), fn () => (new Response())->withHeader('Bad Name', 'x'), fn () => new Response('', 99)] as $make) {
            try {
                $make();
                self::fail('Accepted an invalid response');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
