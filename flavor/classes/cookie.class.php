<?php 
/* 	===========================
	FlavorPHP 2.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 2.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php
/**
 * Cookies are sent with HttpOnly, SameSite=Lax, and Secure on HTTPS by default.
 *
 * A cookie's value can be changed by the visitor. For values the application trusts
 * (a user id, a role...) use setSigned() and getSigned(), which need a secret key in
 * config.php: define('Cookie_Secret', '...a long random string...');
 */
class cookie extends singleton implements ArrayAccess {
	
	private $expire;
	private $httpOnly = true;
	private $sameSite = 'Lax';
	
	public function __construct() {
		$this->expire = time () + 7 * 24 * 3600; // One week by default
	}
	
	public function setExpire($expireTime){
		if (!empty ($expireTime)) {
			$this->expire = time () + $expireTime;
		}
	}

	/**
	 * Lets JavaScript read the cookies set from now on (HttpOnly off). Keep it on unless a script needs them.
	 */
	public function setHttpOnly($httpOnly){
		$this->httpOnly = (bool) $httpOnly;
	}

	/**
	 * 'Lax' (default), 'Strict' or 'None'. 'None' requires HTTPS.
	 */
	public function setSameSite($sameSite){
		$this->sameSite = in_array($sameSite, array('Lax', 'Strict', 'None'), true) ? $sameSite : 'Lax';
	}
	
	public static function getInstance($class = null) {
		return parent::getInstance(static::class);
	}

	public function __set($key, $value){
		$this->send($key, $value, $this->expire, "/");
	}
	
	public function __get($key){
		return $_COOKIE[$key] ?? null;
	}
	
	public function destroy($key){
		$this->send($key, "", time() - 7 * 24 * 3600, "/");
	}
	
	public function set($key, $value,$my_expire=NULL,$my_target=NULL){	
		$expire = ($my_expire)? time()+$my_expire : $this->expire;
		$target = ($my_target)? $my_target : "/";
		$this->send($key, $value, $expire, $target);
	}

	/**
	 * Sets a cookie whose value carries an HMAC, so getSigned() can tell if it was changed.
	 */
	public function setSigned($key, $value, $my_expire=NULL, $my_target=NULL){
		$value = (string) $value;
		$this->set($key, $this->sign($key, $value).'.'.$value, $my_expire, $my_target);
	}

	/**
	 * The value of a cookie set with setSigned(), or null if it is missing or was changed.
	 */
	public function getSigned($key){
		if (!isset($_COOKIE[$key]) || !is_string($_COOKIE[$key]) || strpos($_COOKIE[$key], '.') === false) {
			return null;
		}
		list($signature, $value) = explode('.', $_COOKIE[$key], 2);
		return hash_equals($this->sign($key, $value), $signature) ? $value : null;
	}
	
	public function check($key){
		return array_key_exists($key, $_COOKIE);
	}		

	public function offsetSet(mixed $offset, mixed $value): void {		
		$this->send($offset, $value, $this->expire, "/");
	}
	
	public function offsetGet(mixed $offset): mixed {		
		return $_COOKIE[$offset] ?? null;
	}

	public function offsetUnset(mixed $offset): void {
		$this->send($offset, "", time() - 7 * 24 * 3600, "/");
	}
	
	public function offsetExists(mixed $offset): bool {
		return array_key_exists($offset, $_COOKIE);
	}

	/**
	 * The options setcookie() receives, kept apart so they can be checked.
	 *
	 * @return array{expires: int, path: string, secure: bool, httponly: bool, samesite: string}
	 */
	public function options($expire, $path){
		return array(
			'expires' => (int) $expire,
			'path' => (string) $path,
			'secure' => session::isHttps() || $this->sameSite === 'None',
			'httponly' => $this->httpOnly,
			'samesite' => $this->sameSite,
		);
	}

	private function send($key, $value, $expire, $path){
		if (headers_sent()) {
			return false;
		}
		return setcookie((string) $key, (string) $value, $this->options($expire, $path));
	}

	private function sign($key, $value){
		if (!defined('Cookie_Secret') || strlen((string) constant('Cookie_Secret')) < 32) {
			throw new Exception("Signed cookies need define('Cookie_Secret', '...') in config.php, at least 32 characters long.");
		}
		return hash_hmac('sha256', $key.'|'.$value, (string) constant('Cookie_Secret'));
	}
	
}
?>
