<?php
/* 	===========================
	FlavorPHP 4.0
	The web server's document root is this public/ folder: everything else in the
	project (framework, application, configuration, cache) stays out of reach.

	FlavorPHP is free software licensed under the MIT license
	============================ */

error_reporting(E_ALL);

if (!version_compare(PHP_VERSION, '8.1.0', '>=')) {
	die("FlavorPHP needs PHP 8.1 or higher to run. You are currently running PHP ".PHP_VERSION.".");
}

define('DIRSEP', DIRECTORY_SEPARATOR);
define('Absolute_Path', dirname(__DIR__).DIRSEP);
define('APPDIR', 'app');

$configFile = Absolute_Path.'config.php';

if (!file_exists($configFile)) {
	die('Installation required');
}
require_once $configFile;

require_once Absolute_Path.'src'.DIRSEP.'Autoloader.php';
Flavor\Autoloader::register(Absolute_Path, APPDIR);

use Flavor\Database\Database;
use Flavor\Debug;
use Flavor\ErrorHandler;
use Flavor\Http\Cookie;
use Flavor\Http\Session;
use Flavor\Routing\Router;
use Flavor\Support\Registry;
use Flavor\View\Theme;

ErrorHandler::register();
send_security_headers();

// 'Globals' to be used throughout the application
// usign the _Registry Pattern_

$registry = Registry::getInstance();

try {
	ob_start();

	$path = (substr(Path, strlen(Path) - strlen("/")) == "/") ? Path : Path."/" ;
	$registry->path = $path;

	if(!defined('requiresBD')){
		$db = new Database(defined('DB_Engine') ? DB_Engine : 'mysqli');
	} else {
		if(requiresBD){
			$db = new Database(defined('DB_Engine') ? DB_Engine : 'mysqli');
		} else {
			$db = null;
		}
	}
	$registry->db = $db;

	$views = new appviews();
	$registry->views = $views;

	$themes = new Theme();
	$registry->themes = $themes;

	$session = Session::getInstance();
	$registry->session = $session;

	$cookie = Cookie::getInstance();
	$registry->cookie = $cookie;

	$router = new Router();
	$registry->router = $router;

	$debug = Debug::getInstance();
	$registry->debug = $debug;

	$registry->validateErrors = array();

	$router->dispatch(); // Here starts the party
} catch(Throwable $e) {
	ErrorHandler::handle($e);
	exit(1);
}
