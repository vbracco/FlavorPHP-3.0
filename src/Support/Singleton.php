<?php

namespace Flavor\Support;

/**
 * @deprecated 4.0 The framework no longer uses singletons: its services are shared by
 * Flavor\Container\Container. Kept for application classes that extend it.
 */
class Singleton {
	private static $instances = array();

	public static function getInstance($class) {
		if (!isset(self::$instances[$class])) {
			self::$instances[$class] = new $class();
		}
		return self::$instances[$class];
	}

	private function __clone() {}
}
