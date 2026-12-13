<?php

namespace Flavor\Http\Middleware;

use Flavor\Http\Request;
use Flavor\Http\RequestHandlerInterface;
use Flavor\Http\Response;

/**
 * The same method as PSR-15's MiddlewareInterface: do something before and after the
 * rest of the application ($handler) answers the request.
 *
 *     public function process(Request $request, RequestHandlerInterface $handler): Response {
 *         $response = $handler->handle($request);
 *         return $response->withHeader('X-Time', (string) time());
 *     }
 */
interface MiddlewareInterface {

	public function process(Request $request, RequestHandlerInterface $handler): Response;
}
