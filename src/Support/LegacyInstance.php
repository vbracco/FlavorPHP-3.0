<?php

namespace Flavor\Support;

use Flavor\Container\Container;

/**
 * The getInstance() of FlavorPHP 3.0, kept so applications can move to 4.0 step by
 * step. It returns the service from the default container, so it is the same object
 * that the framework injects.
 */
trait LegacyInstance {

	/**
	 * @deprecated 4.0 Receive the object in your constructor, or use the container.
	 * @param string|null $class ignored, kept for compatibility
	 * @return static
	 */
	public static function getInstance($class = null) {
		return Container::getDefault()->get(static::class);
	}
}
