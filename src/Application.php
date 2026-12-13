<?php

namespace Flavor;

use Flavor\Container\Container;
use Flavor\Database\Database;
use Flavor\Helper\Ajax;
use Flavor\Helper\Html;
use Flavor\Helper\Pagination;
use Flavor\Http\Cookie;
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
		send_security_headers();

		try {
			ob_start();
			$this->container()->get(Router::class)->dispatch();
		} catch (Throwable $e) {
			ErrorHandler::handle($e);
			exit(1);
		}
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
