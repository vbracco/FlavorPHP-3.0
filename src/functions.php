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

// @deprecated 4.0 The SecurityHeaders middleware adds these headers to every response.
if (!function_exists('send_security_headers')) {
	/**
	 * Headers every page gets from index.php: no MIME sniffing, no framing by other
	 * sites, and no full URLs in the Referer sent to other sites.
	 */
	function send_security_headers(): void {
		if (headers_sent()) {
			return;
		}
		header('X-Content-Type-Options: nosniff');
		header('X-Frame-Options: SAMEORIGIN');
		header('Referrer-Policy: strict-origin-when-cross-origin');
	}
}
