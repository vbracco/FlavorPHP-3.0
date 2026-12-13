<?php 
/* 	===========================
	FlavorPHP 3.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 3.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php

/**
 * Last stop for any exception or error that the application does not catch.
 *
 * With define('Debug_Mode', true) in config.php it shows the error and its trace.
 * Otherwise it shows a generic page (app/views/errors/500.php if it exists) and
 * writes the details to the PHP error log, so visitors never see SQL, paths or
 * configuration.
 */
class errorHandler {

	public static function isDebug() {
		return defined('Debug_Mode') && constant('Debug_Mode');
	}

	public static function register() {
		ini_set('display_errors', self::isDebug() ? '1' : '0');
		set_exception_handler(array(self::class, 'handle'));
	}

	public static function handle(Throwable $exception) {
		error_log(sprintf(
			'FlavorPHP: %s: %s in %s:%d',
			get_class($exception),
			$exception->getMessage(),
			$exception->getFile(),
			$exception->getLine()
		));

		while (ob_get_level() > 0) {
			ob_end_clean();
		}
		if (!headers_sent()) {
			http_response_code(500);
			header('Content-Type: text/html; charset=utf-8');
		}
		echo self::render($exception);
	}

	public static function render(Throwable $exception) {
		if (self::isDebug()) {
			return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head><body>'
				.'<h1>'.e(get_class($exception)).'</h1>'
				.'<pre>'.e($exception->getMessage()).'</pre>'
				.'<p>'.e($exception->getFile().':'.$exception->getLine()).'</p>'
				.'<pre>'.e($exception->getTraceAsString()).'</pre>'
				.'</body></html>';
		}

		$page = Absolute_Path.APPDIR.DIRSEP.'views'.DIRSEP.'errors'.DIRSEP.'500.php';
		if (is_file($page)) {
			ob_start();
			include $page;
			return (string) ob_get_clean();
		}
		return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head><body>'
			.'<h1>500 Internal Server Error</h1><p>Something went wrong. Please try again later.</p>'
			.'</body></html>';
	}
}
?>
