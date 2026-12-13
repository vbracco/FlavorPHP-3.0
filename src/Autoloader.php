<?php

namespace Flavor;

/**
 * Loads classes without Composer: the framework's Flavor\ classes from src/ (PSR-4),
 * the bundled gettext reader from lib/, and the application's controllers, models
 * and libraries from app/.
 *
 * It also maps the class names of FlavorPHP 3.0 (controller, models, html...) to the
 * new ones, so an application can move to 4.0 step by step. Those names are
 * deprecated and will be removed in 5.0.
 */
final class Autoloader {

	/** The 3.0 class names, lowercased, and the classes that replace them. */
	public const LEGACY_CLASSES = array(
		'activerecord' => 'Flavor\\Database\\ActiveRecord',
		'models' => 'Flavor\\Database\\Model',
		'dbfactory' => 'Flavor\\Database\\Database',
		'mysqli_db' => 'Flavor\\Database\\MysqliDriver',
		'data' => 'Flavor\\Database\\DriverInterface',
		'cache' => 'Flavor\\Cache\\Cache',
		'cachefile' => 'Flavor\\Cache\\FileCache',
		'controller' => 'Flavor\\Controller\\Controller',
		'restful' => 'Flavor\\Controller\\RestController',
		'cookie' => 'Flavor\\Http\\Cookie',
		'session' => 'Flavor\\Http\\Session',
		'router' => 'Flavor\\Routing\\Router',
		'views' => 'Flavor\\View\\View',
		'themes' => 'Flavor\\View\\Theme',
		'debug' => 'Flavor\\Debug',
		'errorhandler' => 'Flavor\\ErrorHandler',
		'inflector' => 'Flavor\\Support\\Inflector',
		'registry' => 'Flavor\\Support\\Registry',
		'singleton' => 'Flavor\\Support\\Singleton',
		'pluralexpression' => 'Flavor\\I18n\\PluralExpression',
		'l10n' => 'Flavor\\I18n\\L10n',
		'ajax' => 'Flavor\\Helper\\Ajax',
		'antispam' => 'Flavor\\Helper\\Antispam',
		'html' => 'Flavor\\Helper\\Html',
		'pagination' => 'Flavor\\Helper\\Pagination',
		'security' => 'Flavor\\Helper\\Security',
	);

	private const GETTEXT_CLASSES = array(
		'gettext' => 'gettext.php',
		'streams' => 'streams.php',
		'streamreader' => 'streams.php',
		'stringreader' => 'streams.php',
		'cachedfilereader' => 'streams.php',
	);

	private static $registered = false;

	/**
	 * @param string $root   the project folder, with a trailing separator
	 * @param string $appDir the application folder inside $root
	 */
	public static function register($root, $appDir = 'app') {
		if (self::$registered) {
			return;
		}
		self::$registered = true;
		$src = __DIR__.DIRECTORY_SEPARATOR;
		$lib = dirname(__DIR__).DIRECTORY_SEPARATOR.'lib'.DIRECTORY_SEPARATOR.'php-gettext'.DIRECTORY_SEPARATOR;
		$app = $root.$appDir.DIRECTORY_SEPARATOR;

		spl_autoload_register(static function ($class) use ($src, $lib, $app) {
			if (strncmp($class, 'Flavor\\', 7) === 0) {
				$file = $src.str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 7)).'.php';
				if (is_file($file)) {
					require $file;
				}
				return;
			}
			if (strpos($class, '\\') !== false || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class)) {
				return;
			}
			$name = strtolower($class);
			if (isset(self::GETTEXT_CLASSES[$name])) {
				require_once $lib.self::GETTEXT_CLASSES[$name];
				return;
			}
			foreach (array($app.$class.'.php', $app.'controllers'.DIRECTORY_SEPARATOR.$class.'.php',
				$app.'models'.DIRECTORY_SEPARATOR.$class.'.php', $app.'libs'.DIRECTORY_SEPARATOR.$class.'.class.php') as $file) {
				if (is_file($file)) {
					require_once $file;
					return;
				}
			}
			if (isset(self::LEGACY_CLASSES[$name])) {
				class_alias(self::LEGACY_CLASSES[$name], $class);
			}
		});

		require_once $src.'functions.php';
	}
}
