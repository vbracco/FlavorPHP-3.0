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

(new Flavor\Application())->run();
