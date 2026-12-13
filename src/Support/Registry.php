<?php

namespace Flavor\Support;

use ArrayAccess;
use Exception;
use Flavor\Container\Container;

/**
 * Values shared during one request: the base path, the validation errors of the
 * posted form, the current action. Reading a key that was never set returns the
 * container's service of that name ($registry->db, $registry['session']), so 3.0
 * code keeps working.
 */
class Registry implements ArrayAccess {

	private $vars = array();

	/** @var Container */
	private $container;

	public function __construct(?Container $container = null) {
		$this->container = $container ?? Container::getDefault();
	}

	/**
	 * @deprecated 4.0 Receive the registry in your constructor, or use the container.
	 * @param string|null $class ignored, kept for compatibility
	 * @return static
	 */
	public static function getInstance($class = null) {
		return Container::getDefault()->get(self::class);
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
		return $this->read($key);
	}

	public function remove($var) {
		unset($this->vars[$var]);
	}

	public function offsetExists(mixed $offset): bool {
		return isset($this->vars[$offset]);
	}

	public function offsetGet(mixed $offset): mixed {
		return $this->read($offset);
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

	private function read($key) {
		if (isset($this->vars[$key])) {
			return $this->vars[$key];
		}
		// Only lowercase names, so that $registry->foo never builds an arbitrary class.
		if (is_string($key) && preg_match('/^[a-z][a-z0-9_]*$/', $key) && $this->container->has($key)) {
			return $this->container->get($key);
		}
		return null;
	}
}
