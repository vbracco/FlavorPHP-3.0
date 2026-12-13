<?php

declare(strict_types=1);

// The same constants index.php and config.php define, so framework classes can load
// without a web request or a database.
define('DIRSEP', DIRECTORY_SEPARATOR);
define('Absolute_Path', dirname(__DIR__) . DIRSEP);
define('APPDIR', 'app');
define('Path', '/');
define('requiresBD', false);
define('DB_Engine', 'mysqli');
define('DB_Server', 'localhost');
define('DB_name', '');
define('DB_User', '');
define('DB_Password', '');
define('DB_Port', false);

require dirname(__DIR__) . '/vendor/autoload.php';

// controller, views, html and ajax read the base path from the registry.
registry::getInstance()->path = Path;
