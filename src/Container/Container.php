<?php

namespace Flavor\Container;

use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;

/**
 * Builds and shares the application's services.
 *
 *     $container->share('mailer', fn (Container $c) => new Mailer($c->get('config')));
 *     $container->set('path', '/');
 *     $mailer = $container->get('mailer');
 *
 * get() also builds any class that was not registered, filling its constructor
 * arguments from their types (autowiring), and keeps the instance: every get() of the
 * same id returns the same object. make() builds a new instance each time.
 */
class Container implements ContainerInterface {

	/** @var array<string, callable> */
	private $factories = array();

	/** @var array<string, mixed> */
	private $instances = array();

	/** @var array<string, string> */
	private $aliases = array();

	/** @var array<string, true> */
	private $building = array();

	/** @var Container|null */
	private static $default = null;

	public function __construct() {
		$this->instances[self::class] = $this;
		$this->aliases[ContainerInterface::class] = self::class;
	}

	/**
	 * Stores a ready value or object under $id.
	 */
	public function set(string $id, $value): void {
		unset($this->factories[$id], $this->aliases[$id]);
		$this->instances[$id] = $value;
	}

	/**
	 * Registers a factory that builds $id the first time it is requested. It receives
	 * the container.
	 */
	public function share(string $id, callable $factory): void {
		unset($this->instances[$id], $this->aliases[$id]);
		$this->factories[$id] = $factory;
	}

	/**
	 * Makes $alias return the same entry as $id.
	 */
	public function alias(string $alias, string $id): void {
		unset($this->instances[$alias], $this->factories[$alias]);
		$this->aliases[$alias] = $id;
	}

	public function has(string $id): bool {
		$id = $this->resolveAlias($id);
		return array_key_exists($id, $this->instances) || isset($this->factories[$id]) || $this->isBuildable($id);
	}

	public function get(string $id) {
		$id = $this->resolveAlias($id);
		if (array_key_exists($id, $this->instances)) {
			return $this->instances[$id];
		}
		if (isset($this->building[$id])) {
			throw new ContainerException("Circular dependency while building '".$id."'");
		}
		$this->building[$id] = true;
		try {
			if (isset($this->factories[$id])) {
				$value = call_user_func($this->factories[$id], $this);
			} elseif ($this->isBuildable($id)) {
				$value = $this->make($id);
			} else {
				throw new NotFoundException("No entry or class found for '".$id."'");
			}
		} finally {
			unset($this->building[$id]);
		}
		return $this->instances[$id] = $value;
	}

	/**
	 * Builds a new instance of $class. Constructor arguments come from $parameters (by
	 * name), then from the container (by class type), then from their default value.
	 *
	 * @param array<string, mixed> $parameters
	 */
	public function make(string $class, array $parameters = array()): object {
		if (!class_exists($class)) {
			throw new NotFoundException("Class '".$class."' not found");
		}
		$reflection = new ReflectionClass($class);
		if (!$reflection->isInstantiable()) {
			throw new ContainerException("Class '".$class."' cannot be instantiated");
		}
		$constructor = $reflection->getConstructor();
		if ($constructor === null) {
			return $reflection->newInstance();
		}

		$arguments = array();
		foreach ($constructor->getParameters() as $parameter) {
			$name = $parameter->getName();
			if (array_key_exists($name, $parameters)) {
				$arguments[] = $parameters[$name];
				continue;
			}
			$type = $parameter->getType();
			if ($type instanceof ReflectionNamedType && !$type->isBuiltin() && $this->has($type->getName())) {
				$arguments[] = $this->get($type->getName());
				continue;
			}
			if ($parameter->isDefaultValueAvailable()) {
				try {
					$arguments[] = $parameter->getDefaultValue();
				} catch (ReflectionException $e) {
					throw new ContainerException($e->getMessage(), 0, $e);
				}
				continue;
			}
			if ($type !== null && $parameter->allowsNull()) {
				$arguments[] = null;
				continue;
			}
			throw new ContainerException("Cannot resolve parameter \$".$name." of ".$class."::__construct()");
		}
		return $reflection->newInstanceArgs($arguments);
	}

	/**
	 * The container that the deprecated getInstance() methods and models created with
	 * "new" use. Flavor\Application sets it.
	 */
	public static function getDefault(): self {
		if (self::$default === null) {
			self::$default = new self();
		}
		return self::$default;
	}

	public static function setDefault(?self $container): void {
		self::$default = $container;
	}

	private function resolveAlias(string $id): string {
		$seen = array();
		while (isset($this->aliases[$id]) && !isset($seen[$id])) {
			$seen[$id] = true;
			$id = $this->aliases[$id];
		}
		return $id;
	}

	private function isBuildable(string $id): bool {
		return class_exists($id) && (new ReflectionClass($id))->isInstantiable();
	}
}
