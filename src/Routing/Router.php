<?php

namespace Flavor\Routing;

use Flavor\Container\Container;
use Flavor\Controller\Controller;
use Flavor\Controller\RestController;
use Flavor\Http\HttpException;
use Flavor\Http\Request;
use Flavor\Http\RequestHandlerInterface;
use Flavor\Http\Response;
use Flavor\Http\ResponseException;
use Flavor\Support\Registry;
use InvalidArgumentException;
use ReflectionMethod;
use Throwable;

/**
 * Finds the code for a request and returns its response.
 *
 * Routes declared in app/routes.php come first:
 *
 *     $this->get('posts/{id:\d+}', 'posts@show');      // posts_controller::show($id)
 *     $this->post('posts', 'posts@create');
 *     $this->get('ping', fn (Request $request) => Response::text('pong'));
 *
 * Then the conventional URLs: controller/action/param, with the rewrites of add().
 */
class Router implements RequestHandlerInterface {

	private const METHODS = array('GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS');

	private $registry;
	private $container;

	/** @var array<string, string> target => pattern, for add() */
	private $routes = array();

	/** @var array<int, array{methods: array<int, string>, regex: string, handler: mixed}> */
	private $explicit = array();

	/** @var string */
	private $controllersDir;

	public function __construct(Registry $registry, Container $container, ?string $controllersDir = null) {
		$this->registry = $registry;
		$this->container = $container;
		$this->controllersDir = $controllersDir ?? Absolute_Path.APPDIR.DIRSEP.'controllers';
		$this->getRoutes();
	}

	/**
	 * @deprecated 4.0 Use handle() with a Request. Kept for code that called dispatch().
	 */
	public function dispatch() {
		$this->handle(Request::fromGlobals((string) $this->registry['path']))->send();
	}

	public function handle(Request $request): Response {
		// Controllers built from here on receive this request.
		$this->container->set(Request::class, $request);
		$this->container->set('request', $request);

		$path = $request->getPath();
		$method = $request->getMethod();
		$allowed = array();
		foreach ($this->explicit as $route) {
			if (!preg_match($route['regex'], $path, $matches)) {
				continue;
			}
			if (!in_array($method, $route['methods'], true) && !($method === 'HEAD' && in_array('GET', $route['methods'], true))) {
				$allowed = array_merge($allowed, $route['methods']);
				continue;
			}
			$params = array();
			foreach ($matches as $name => $value) {
				if (is_string($name)) {
					$params[$name] = $value;
					$request = $request->withAttribute($name, $value);
				}
			}
			$this->container->set(Request::class, $request);
		$this->container->set('request', $request);
			return $this->runHandler($route['handler'], $request, $params);
		}
		if ($allowed) {
			throw new HttpException(405, '', array('Allow' => implode(', ', array_unique($allowed))));
		}

		list($controller, $action, $param) = $this->resolve($path);
		if ($controller === null) {
			return $this->startPage();
		}
		return $this->runAction($controller, $action, $param === null ? array() : array($param), $request);
	}

	public function get($pattern, $handler) {
		$this->map(array('GET'), $pattern, $handler);
	}

	public function post($pattern, $handler) {
		$this->map(array('POST'), $pattern, $handler);
	}

	public function put($pattern, $handler) {
		$this->map(array('PUT'), $pattern, $handler);
	}

	public function patch($pattern, $handler) {
		$this->map(array('PATCH'), $pattern, $handler);
	}

	public function delete($pattern, $handler) {
		$this->map(array('DELETE'), $pattern, $handler);
	}

	public function any($pattern, $handler) {
		$this->map(self::METHODS, $pattern, $handler);
	}

	/**
	 * Declares a route. {name} matches one path segment, {name:regex} what the regex
	 * matches. The handler is "controller@action" (posts@show runs
	 * posts_controller::show() with the values in order) or a callable that receives the
	 * request and the values, and returns a Response or a string.
	 *
	 * @param array<int, string> $methods
	 * @param mixed $handler
	 */
	public function map(array $methods, $pattern, $handler) {
		$methods = array_map('strtoupper', $methods);
		foreach ($methods as $method) {
			if (!in_array($method, self::METHODS, true)) {
				throw new InvalidArgumentException("Unknown HTTP method '".$method."'");
			}
		}
		if (!is_callable($handler) && !(is_string($handler) && preg_match('/^[A-Za-z0-9_]+@[A-Za-z][A-Za-z0-9_]*$/', $handler))) {
			throw new InvalidArgumentException('A route handler is "controller@action" or a callable');
		}
		$this->explicit[] = array('methods' => $methods, 'regex' => $this->compile((string) $pattern), 'handler' => $handler);
	}

	/**
	 * Rewrites URLs that match $GET (a regex) to $target ("controller/action/$1").
	 */
	public function add($GET, $target){
		if(is_array($target)){
			$controller = isset($target['controller'])?$target['controller']:'index';
			$action = isset($target['action'])?$target['action']:'index';
			$params = isset($target['params'])?$target['params']:null;
			$target = "$controller/$action/$params";
		}
		$this->routes[$target] = $GET;
	}

	/**
	 * Whether a URL may run $action on $controller. Only public methods the application
	 * declares in its own controllers are actions, plus index(). The framework's public
	 * methods (render, redirect, renderTheme...), constructors, static methods and names
	 * starting with "_" are not.
	 *
	 * @param object|string $controller
	 */
	public function isAction($controller, $action){
		if(!is_string($action) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $action)){
			return false;
		}
		if(!method_exists($controller, $action)){
			return false;
		}
		$method = new ReflectionMethod($controller, $action);
		if(!$method->isPublic() || $method->isStatic() || $method->isAbstract() || $method->isConstructor() || $method->isDestructor()){
			return false;
		}
		$declaringClass = strtolower($method->getDeclaringClass()->getName());
		$frameworkClasses = array(strtolower(Controller::class), strtolower(RestController::class), 'appcontroller');
		if(in_array($declaringClass, $frameworkClasses, true) && strtolower($action) !== 'index'){
			return false;
		}
		return true;
	}

	/**
	 * @param array<string, string> $params
	 */
	private function runHandler($handler, Request $request, array $params) {
		if (is_string($handler) && !is_callable($handler)) {
			list($controller, $action) = explode('@', $handler, 2);
			return $this->runAction($controller, $action, array_values($params), $request);
		}
		return $this->capture(function () use ($handler, $request, $params) {
			return call_user_func_array($handler, array_merge(array($request), array_values($params)));
		});
	}

	/**
	 * @param array<int, string> $args
	 */
	private function runAction($controller, $action, array $args, Request $request) {
		if (!$this->controllerExists($controller)) {
			throw new HttpException(404);
		}
		if (isset($this->registry['action'])) {
			$this->registry->modify('action', $action);
		} else {
			$this->registry->action = $action;
		}
		$class = $controller.'_controller';

		return $this->capture(function () use ($class, $action, $args) {
			$instance = $this->container->make($class);
			if (!$this->isAction($instance, $action)) {
				throw new HttpException(404);
			}
			$instance->action = $action;
			$instance->params = $args ? $args[0] : null;
			return $instance->$action(...$args);
		});
	}

	/**
	 * Runs $code and builds the response from what it returns (a Response or a string),
	 * what it echoes, or the response that render(), redirect() or response() throws.
	 */
	private function capture(callable $code) {
		$level = ob_get_level();
		ob_start();
		try {
			$result = $code();
		} catch (ResponseException $e) {
			$output = $this->endBuffer($level);
			$response = $e->getResponse();
			if ($output !== '' && $response->getStatusCode() < 300) {
				$response = $response->withBody($output.$response->getBody());
			}
			return $response;
		} catch (Throwable $e) {
			$this->endBuffer($level);
			throw $e;
		}
		$output = $this->endBuffer($level);

		if ($result instanceof Response) {
			return $output === '' ? $result : $result->withBody($output.$result->getBody());
		}
		if (is_string($result) || is_int($result) || is_float($result)) {
			$output .= $result;
		}
		return Response::html($output);
	}

	private function endBuffer($level) {
		$output = '';
		while (ob_get_level() > $level) {
			$output = (string) ob_get_clean().$output;
		}
		return $output;
	}

	private function startPage() {
		$path = Absolute_Path.APPDIR.DIRSEP.'views'.DIRSEP.'start'.DIRSEP.'index.php';
		if (!is_file($path)) {
			throw new HttpException(404);
		}
		return $this->capture(function () use ($path) {
			include $path;
		});
	}

	/**
	 * The controller, action and parameter of a conventional URL. A null controller
	 * means the start page.
	 *
	 * @return array{0: string|null, 1: string, 2: string|null}
	 */
	private function resolve($path) {
		$parts = $this->rewrite($this->segments($path === '' ? 'index' : $path));

		if (is_numeric($parts[0])) {
			return array('index', 'index', $parts[0]);
		}
		if (!$this->controllerExists($parts[0])) {
			if ($parts[0] === 'index') {
				return array(null, 'index', null);
			}
			throw new HttpException(404);
		}
		$controller = $parts[0];
		if (isset($parts[1]) && is_numeric($parts[1]) && $parts[1]) {
			return array($controller, 'index', $parts[1]);
		}
		if (isset($parts[1])) {
			return array($controller, $parts[1], $parts[2] ?? null);
		}
		return array($controller, 'index', null);
	}

	/**
	 * Applies the first matching add() rewrite. A catch-all rule does not hide an
	 * existing controller.
	 *
	 * @param array<int, string> $parts
	 * @return array<int, string>
	 */
	private function rewrite(array $parts) {
		$uri = implode('/', $parts).'/';
		foreach ($this->routes as $target => $route) {
			if (preg_match('|^'.$route.'/$|', $uri !== 'index/' ? $uri : '', $out)) {
				unset($out[0]);
				foreach ($out as $k => $v) {
					$target = str_replace('$'.$k, $v, $target);
				}
				if (!($this->controllerExists($parts[0]) && ($route == '(.*)' || $route == '(.+)'))) {
					$rewritten = $this->segments($target);
					return $rewritten ?: array('index');
				}
			}
		}
		return $parts;
	}

	/** @return array<int, string> */
	private function segments($path) {
		$parts = array();
		foreach (explode('/', (string) $path) as $part) {
			$part = trim($part);
			if ($part !== '') {
				$parts[] = $part;
			}
		}
		return $parts ?: array('index');
	}

	private function compile($pattern) {
		$pattern = trim($pattern, '/');
		$regex = preg_replace_callback('/\{([A-Za-z_][A-Za-z0-9_]*)(?::((?:[^{}]+|\{[^{}]*\})+))?\}|[^{]+/', function ($m) {
			if ($m[1] === null) {
				return preg_quote((string) $m[0], '#');
			}
			return '(?P<'.$m[1].'>'.($m[2] ?? '[^/]+').')';
		}, $pattern, -1, $count, PREG_UNMATCHED_AS_NULL);
		$regex = '#^'.$regex.'$#';
		if (@preg_match($regex, '') === false) {
			throw new InvalidArgumentException("Invalid route pattern '".$pattern."'");
		}
		return $regex;
	}

	private function controllerExists($controller){
		if(!is_string($controller) || !preg_match('/^[A-Za-z0-9_]+$/', $controller)){
			return false;
		}
		return is_file($this->controllersDir.DIRSEP."{$controller}_controller.php");
	}

	/*
	 * Obtiene las rutas desde el archivo app/routes.php
	 */
	private function getRoutes(){
		require(Absolute_Path.APPDIR.DIRSEP.'routes.php');
	}
}
