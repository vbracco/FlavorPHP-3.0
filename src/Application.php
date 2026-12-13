<?php

namespace Flavor;

use Flavor\Container\Container;
use Flavor\Database\Database;
use Flavor\Helper\Ajax;
use Flavor\Helper\Html;
use Flavor\Helper\Pagination;
use Flavor\Http\Cookie;
use Flavor\Http\Middleware\ErrorResponses;
use Flavor\Http\Middleware\MiddlewareInterface;
use Flavor\Http\Middleware\Pipeline;
use Flavor\Http\Middleware\SecurityHeaders;
use Flavor\Http\Request;
use Flavor\Http\Response;
use Flavor\Http\Session;
use Flavor\I18n\L10n;
use Flavor\Routing\Router;
use Flavor\Support\Registry;
use Flavor\View\Theme;
use Flavor\View\View;
use Throwable;

/**
 * Wires the framework's services into a container and handles the request.
 *
 *     (new Flavor\Application())->run();
 *
 * Services are built the first time they are used. Override services() to add yours
 * or replace the framework's: $container->share('mailer', fn ($c) => new Mailer());
 */
class Application {

	/** @var Container|null */
	private $container = null;

	public function container(): Container {
		if ($this->container === null) {
			$this->container = new Container();
			$this->services($this->container);
			Container::setDefault($this->container);
		}
		return $this->container;
	}

	public function run(): void {
		ErrorHandler::register();

		try {
			$container = $this->container();
			$request = Request::fromGlobals((string) $container->get('path'));
			$response = $this->handle($request);
		} catch (Throwable $e) {
			ErrorHandler::handle($e);
			exit(1);
		}
		$response->send();
	}

	/**
	 * Answers $request through the middleware and the router. Useful in tests:
	 * $app->handle(new Request('GET', 'posts'))->getStatusCode().
	 */
	public function handle(Request $request): Response {
		$container = $this->container();
		$middleware = array();
		foreach ($this->middleware() as $entry) {
			$middleware[] = is_string($entry) ? $container->get($entry) : $entry;
		}
		return (new Pipeline($middleware, $container->get(Router::class)))->handle($request);
	}

	/**
	 * The middleware every request goes through, outermost first: class names (built by
	 * the container) or objects. Override it to add your own:
	 *
	 *     protected function middleware(): array {
	 *         return array_merge(parent::middleware(), [AuthMiddleware::class]);
	 *     }
	 *
	 * @return array<int, string|MiddlewareInterface>
	 */
	protected function middleware(): array {
		return array(SecurityHeaders::class, ErrorResponses::class);
	}

	protected function services(Container $container): void {
		$path = defined('Path') ? (string) constant('Path') : '/';
		$container->set('path', substr($path, -1) === '/' ? $path : $path.'/');

		$container->share(Registry::class, function (Container $c) {
			$registry = new Registry($c);
			$registry->validateErrors = array();
			return $registry;
		});

		$container->share('db', function () {
			$required = !defined('requiresBD') || constant('requiresBD');
			return $required ? new Database(defined('DB_Engine') ? constant('DB_Engine') : 'mysqli') : null;
		});
		$container->alias(Database::class, 'db');

		$container->share('views', function (Container $c) {
			return $c->make(class_exists('appviews') ? 'appviews' : View::class);
		});
		$container->alias(View::class, 'views');

		$aliases = array(
			'registry' => Registry::class,
			'themes' => Theme::class,
			'session' => Session::class,
			'cookie' => Cookie::class,
			'router' => Router::class,
			'debug' => Debug::class,
			'html' => Html::class,
			'ajax' => Ajax::class,
			'l10n' => L10n::class,
			'pagination' => Pagination::class,
		);
		foreach ($aliases as $alias => $class) {
			$container->alias($alias, $class);
		}
	}
}
