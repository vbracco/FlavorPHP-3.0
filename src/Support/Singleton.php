<?php

namespace Flavor\Support;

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
