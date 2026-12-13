<?php
/* 	===========================
	FlavorPHP
	Global helper functions, loaded by index.php.
	============================ */

if (!function_exists('e')) {
	/**
	 * Escapes a value for HTML text or a quoted attribute. Use it in views for every
	 * value that is not trusted HTML: <?php echo e($post['title']); ?>
	 */
	function e($value): string {
		if ($value === null || is_bool($value)) {
			return $value ? '1' : '';
		}
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
	}
}
