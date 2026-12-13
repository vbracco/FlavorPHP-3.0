<?php

namespace Flavor\Container;

/**
 * The same methods as PSR-11's Psr\Container\ContainerInterface, declared here because
 * FlavorPHP has no runtime dependencies.
 */
interface ContainerInterface {

	/**
	 * @throws NotFoundException when there is no entry for $id
	 * @throws ContainerException when the entry cannot be built
	 */
	public function get(string $id);

	public function has(string $id): bool;
}
