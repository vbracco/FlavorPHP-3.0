<?php 
/* 	===========================
	FlavorPHP 4.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 4.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php
// true only while developing: shows errors with their trace. Keep it false in production.
define('Debug_Mode', false);
define('requiresBD', false);
define('DB_Engine', 'mysqli'); // 'mysqli' or 'pdo' (pdo_mysql). The old 'mysql' driver was removed ('mysql' is mapped to 'mysqli').
define('DB_Server', 'localhost');
define('DB_name', '');
define('DB_User', '');
define('DB_Password', '');
define('DB_Port', false);
define('DB_Charset', 'utf8mb4'); // Connection character set.
define('Path', '');
// Secret key for signed cookies ($this->cookie->setSigned()). Use at least 32 random characters.
// define('Cookie_Secret', '');
?>