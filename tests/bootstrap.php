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
// The integration tests use these; see tests/Integration/DatabaseTestCase.php.
define('DB_Server', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_name', getenv('DB_NAME') ?: 'flavor_test');
define('DB_User', getenv('DB_USER') ?: 'flavor');
define('DB_Password', getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : 'flavor');
define('DB_Port', getenv('DB_PORT') ?: false);
// Keep the cache tests out of the project's cache/ folder.
define('Cache_Dir', sys_get_temp_dir() . DIRSEP . 'flavor-tests-' . getmypid());

require dirname(__DIR__) . '/vendor/autoload.php';
// The framework's own autoloader, as public/index.php uses it (with the 3.0 class aliases).
require_once dirname(__DIR__) . '/src/Autoloader.php';
Flavor\Autoloader::register(Absolute_Path, APPDIR);

// The same services as a request, without dispatching it. It becomes the default
// container, which getInstance() and models created with "new" use.
(new Flavor\Application())->container();
