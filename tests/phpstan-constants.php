<?php

// Constants that config.php and index.php define at runtime, declared for PHPStan.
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
