<?php

namespace Flavor\Http\Middleware;

use Flavor\Http\Request;
use Flavor\Http\RequestHandlerInterface;
use Flavor\Http\Response;

/**
 * Runs the middleware in order, the first one outermost, and then $handler.
 */
class Pipeline implements RequestHandlerInterface {

	/** @var array<int, MiddlewareInterface> */
	private $middleware;

	/** @var RequestHandlerInterface */
	private $handler;

	/** @param array<int, MiddlewareInterface> $middleware */
	public function __construct(array $middleware, RequestHandlerInterface $handler) {
		$this->middleware = array_values($middleware);
		$this->handler = $handler;
	}

	public function handle(Request $request): Response {
		if (!$this->middleware) {
			return $this->handler->handle($request);
		}
		$next = new self(array_slice($this->middleware, 1), $this->handler);
		return $this->middleware[0]->process($request, $next);
	}
}
