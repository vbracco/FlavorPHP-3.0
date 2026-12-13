<?php

namespace Flavor\Http\Middleware;

use Flavor\ErrorHandler;
use Flavor\Http\HttpException;
use Flavor\Http\Request;
use Flavor\Http\RequestHandlerInterface;
use Flavor\Http\Response;
use Throwable;

/**
 * Turns exceptions into responses. An HttpException becomes its status, with the page
 * app/views/errors/<status>.php when it exists. Any other exception is logged and
 * becomes a 500 page, with details only when Debug_Mode is on.
 */
class ErrorResponses implements MiddlewareInterface {

	public function process(Request $request, RequestHandlerInterface $handler): Response {
		$level = ob_get_level();
		try {
			return $handler->handle($request);
		} catch (HttpException $e) {
			self::cleanBuffers($level);
			$response = Response::html(self::errorPage($e->getStatusCode(), $e->getMessage()), $e->getStatusCode());
			foreach ($e->getHeaders() as $name => $value) {
				$response = $response->withHeader($name, $value);
			}
			return $response;
		} catch (Throwable $e) {
			self::cleanBuffers($level);
			ErrorHandler::log($e);
			return Response::html(ErrorHandler::render($e), 500);
		}
	}

	public static function errorPage($status, $message = '') {
		$page = Absolute_Path.APPDIR.DIRSEP.'views'.DIRSEP.'errors'.DIRSEP.((int) $status).'.php';
		if (is_file($page)) {
			ob_start();
			include $page;
			return (string) ob_get_clean();
		}
		$title = $status.' '.((new Response('', (int) $status))->getReasonPhrase());
		return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'.e($title).'</title></head><body>'
			.'<h1>'.e($title).'</h1>'.($message !== '' ? '<p>'.e($message).'</p>' : '').'</body></html>';
	}

	private static function cleanBuffers($level) {
		while (ob_get_level() > $level) {
			ob_end_clean();
		}
	}
}
