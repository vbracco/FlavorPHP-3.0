<?php 
/* 	===========================
	FlavorPHP 2.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 2.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php
class session extends singleton implements ArrayAccess {

	const CSRF_KEY = '_csrf_token';

	public function __construct() {
		if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
			session_start(array(
				'cookie_httponly' => true,
				'cookie_secure' => self::isHttps(),
				'cookie_samesite' => 'Lax',
				'use_strict_mode' => true,
				'use_only_cookies' => true,
			));
		}
	}

	public static function getInstance($class = null) {
		return parent::getInstance(static::class);
	}

	/**
	 * Whether the current request came over HTTPS (directly or through a proxy that says so).
	 */
	public static function isHttps() {
		if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
			return true;
		}
		if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
			return true;
		}
		return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
	}

	/**
	 * Gives the session a new id and deletes the old one. Call it right after a user
	 * logs in or out, so an id an attacker planted or saw before can no longer be used.
	 */
	public function regenerate() {
		if (session_status() === PHP_SESSION_ACTIVE) {
			session_regenerate_id(true);
		}
		unset($_SESSION["flavor_fwk_session"][self::CSRF_KEY]);
	}

	/**
	 * The CSRF token of this session, created on first use. html->form() adds it to forms.
	 */
	public function csrfToken() {
		if (empty($_SESSION["flavor_fwk_session"][self::CSRF_KEY]) || !is_string($_SESSION["flavor_fwk_session"][self::CSRF_KEY])) {
			$_SESSION["flavor_fwk_session"][self::CSRF_KEY] = bin2hex(random_bytes(32));
		}
		return $_SESSION["flavor_fwk_session"][self::CSRF_KEY];
	}

	/**
	 * Whether $token is this session's CSRF token, compared in constant time.
	 */
	public function isValidCsrfToken($token) {
		$expected = isset($_SESSION["flavor_fwk_session"][self::CSRF_KEY]) ? $_SESSION["flavor_fwk_session"][self::CSRF_KEY] : null;
		return is_string($expected) && $expected !== '' && is_string($token) && hash_equals($expected, $token);
	}

	public function __set($key, $value){
		$_SESSION["flavor_fwk_session"][$key] = $value;
	}
	
	public function __get($key){
		return $_SESSION["flavor_fwk_session"][$key] ?? null;
	}
	
	public function destroy($key){
		unset($_SESSION["flavor_fwk_session"][$key]);
	}
	
	public function check($key){
		return isset($_SESSION["flavor_fwk_session"][$key]);
	}
	
	function flash($value){
		$_SESSION["flavor_fwk_session"]["flash"] = $value;
	}
	
	function issetFlash(){
		if (!isset($_SESSION["flavor_fwk_session"]["flash"]) or $_SESSION["flavor_fwk_session"]["flash"] == ""){
			return false;
		}
		return true;
	}	
	
	function getFlash(){
		if (isset($_SESSION["flavor_fwk_session"]["flash"])){
			$flash = $_SESSION["flavor_fwk_session"]["flash"];
			$_SESSION["flavor_fwk_session"]["flash"] = "";
			return $flash;
		}
		return "";
	}

	public function offsetExists(mixed $offset): bool {
		return isset($_SESSION["flavor_fwk_session"][$offset]);
	}	

	public function offsetSet(mixed $offset, mixed $value): void {
		$_SESSION["flavor_fwk_session"][$offset] = $value;
	}
	
	public function offsetGet(mixed $offset): mixed {
		return $_SESSION["flavor_fwk_session"][$offset] ?? null;
	}

	public function offsetUnset(mixed $offset): void {
		unset($_SESSION["flavor_fwk_session"][$offset]);
	}
	
}
?>
