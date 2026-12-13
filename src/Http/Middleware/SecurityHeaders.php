<?php

namespace Flavor\Http\Middleware;

use Flavor\Http\Request;
use Flavor\Http\RequestHandlerInterface;
use Flavor\Http\Response;

/**
 * Adds nosniff, X-Frame-Options and Referrer-Policy to every response that does not
 * set them itself.
 */
class SecurityHeaders implements MiddlewareInterface {

	public const HEADERS = array(
		'X-Content-Type-Options' => 'nosniff',
		'X-Frame-Options' => 'SAMEORIGIN',
		'Referrer-Policy' => 'strict-origin-when-cross-origin',
	);

	public function process(Request $request, RequestHandlerInterface $handler): Response {
		$response = $handler->handle($request);
		foreach (self::HEADERS as $name => $value) {
			if (!$response->hasHeader($name)) {
				$response = $response->withHeader($name, $value);
			}
		}
		return $response;
	}
}
