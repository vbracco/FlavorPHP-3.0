<?php 
/* 	===========================
	FlavorPHP 3.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 3.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php

class registry extends singleton implements ArrayAccess {

	private $vars = array();

	public function __construct() { }
	
	public static function getInstance($class = null) {
		return parent::getInstance(static::class);
	}
	
	public function __set($key, $value){
		if (isset($this->vars[$key]) == true) {
			throw new Exception("Unable to set var '".$key."'. Already set. Use modify() to change it.");
		}

		$this->vars[$key] = $value;
	}
	
	public function modify($key, $value){
		if (isset($this->vars[$key]) == false) {
			throw new Exception("The var '".$key."' does not exist.");
		}
		$this->vars[$key] = $value;
		return true;
	}
	
	public function __get($key){
		if (isset($this->vars[$key]) == false) {
			return null;
		}

		return $this->vars[$key];
	}

	public function remove($var) {
		unset($this->vars[$var]);
	}

	public function offsetExists(mixed $offset): bool {
		return isset($this->vars[$offset]);
	}

	public function offsetGet(mixed $offset): mixed {
		if (isset($this->vars[$offset]) == false) {
			return null;
		}

		return $this->vars[$offset];
	}

	public function offsetSet(mixed $offset, mixed $value): void {
		if (isset($this->vars[$offset]) == true) {
			throw new Exception("Unable to set var '".$offset."'. Already set.");
		}

		$this->vars[$offset] = $value;
	}

	public function offsetUnset(mixed $offset): void {
		unset($this->vars[$offset]);
	}
	
}
?>