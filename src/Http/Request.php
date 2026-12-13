<?php

namespace Flavor\Http;

/**
 * An HTTP request. It follows the names of PSR-7's ServerRequestInterface (getMethod,
 * getHeaderLine, getQueryParams, getParsedBody, getAttribute, with...) and, like it,
 * never changes: the with...() methods return a copy.
 *
 * getPath() is the route inside the application, without the base path: "posts/edit/3".
 */
class Request {

	/** @var string */
	private $method;
	/** @var string */
	private $path;
	/** @var array<string, mixed> */
	private $query;
	/** @var array<string, mixed>|null */
	private $parsedBody;
	/** @var array<string, array<int, string>> lowercase name => values */
	private $headers = array();
	/** @var array<string, string> */
	private $cookies;
	/** @var array<string, mixed> */
	private $server;
	/** @var array<string, mixed> */
	private $attributes = array();
	/** @var string|null */
	private $body;

	/**
	 * @param array<string, mixed> $query
	 * @param array<string, mixed>|null $parsedBody
	 * @param array<string, string|array<int, string>> $headers
	 * @param array<string, string> $cookies
	 * @param array<string, mixed> $server
	 */
	public function __construct($method = 'GET', $path = '', array $query = array(), ?array $parsedBody = null,
		array $headers = array(), array $cookies = array(), array $server = array(), $body = null) {
		$this->method = strtoupper((string) $method);
		$this->path = self::normalizePath((string) $path);
		$this->query = $query;
		$this->parsedBody = $parsedBody;
		foreach ($headers as $name => $value) {
			$this->headers[strtolower((string) $name)] = is_array($value) ? array_values(array_map('strval', $value)) : array((string) $value);
		}
		$this->cookies = $cookies;
		$this->server = $server;
		$this->body = $body === null ? null : (string) $body;
	}

	/**
	 * The request PHP received. The route comes from the "url" parameter that the
	 * .htaccess rewrite adds, or else from REQUEST_URI without $basePath.
	 */
	public static function fromGlobals($basePath = '/') {
		$server = $_SERVER;
		$headers = array();
		foreach ($server as $key => $value) {
			if (strncmp($key, 'HTTP_', 5) === 0) {
				$headers[str_replace('_', '-', substr($key, 5))] = (string) $value;
			} elseif (in_array($key, array('CONTENT_TYPE', 'CONTENT_LENGTH'), true)) {
				$headers[str_replace('_', '-', $key)] = (string) $value;
			}
		}

		$query = $_GET;
		if (isset($query['url']) && is_string($query['url'])) {
			$path = $query['url'];
			unset($query['url']);
		} else {
			$path = (string) parse_url((string) ($server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
			$basePath = '/'.trim((string) $basePath, '/').'/';
			if ($basePath !== '//' && strncmp($path.'/', $basePath, strlen($basePath)) === 0) {
				$path = substr($path, strlen($basePath));
			}
		}

		$method = (string) ($server['REQUEST_METHOD'] ?? 'GET');
		return new self($method, $path, $query, $method === 'POST' ? $_POST : null, $headers, $_COOKIE, $server);
	}

	public function getMethod() {
		return $this->method;
	}

	public function withMethod($method) {
		$copy = clone $this;
		$copy->method = strtoupper((string) $method);
		return $copy;
	}

	public function getPath() {
		return $this->path;
	}

	public function withPath($path) {
		$copy = clone $this;
		$copy->path = self::normalizePath((string) $path);
		return $copy;
	}

	/** @return array<string, mixed> */
	public function getQueryParams() {
		return $this->query;
	}

	/** @return array<string, mixed>|null */
	public function getParsedBody() {
		return $this->parsedBody;
	}

	/** @param array<string, mixed>|null $data */
	public function withParsedBody($data) {
		$copy = clone $this;
		$copy->parsedBody = $data;
		return $copy;
	}

	/** The raw body: php://input unless the request was built with one. */
	public function getBody() {
		if ($this->body === null) {
			$this->body = (string) file_get_contents('php://input');
		}
		return $this->body;
	}

	public function hasHeader($name) {
		return isset($this->headers[strtolower((string) $name)]);
	}

	/** @return array<int, string> */
	public function getHeader($name) {
		return $this->headers[strtolower((string) $name)] ?? array();
	}

	public function getHeaderLine($name) {
		return implode(', ', $this->getHeader($name));
	}

	public function withHeader($name, $value) {
		$copy = clone $this;
		$copy->headers[strtolower((string) $name)] = is_array($value) ? array_values(array_map('strval', $value)) : array((string) $value);
		return $copy;
	}

	/** @return array<string, string> */
	public function getCookieParams() {
		return $this->cookies;
	}

	/** @return array<string, mixed> */
	public function getServerParams() {
		return $this->server;
	}

	/** @return array<string, mixed> */
	public function getAttributes() {
		return $this->attributes;
	}

	public function getAttribute($name, $default = null) {
		return array_key_exists($name, $this->attributes) ? $this->attributes[$name] : $default;
	}

	public function withAttribute($name, $value) {
		$copy = clone $this;
		$copy->attributes[$name] = $value;
		return $copy;
	}

	public function isAjax() {
		return $this->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
	}

	/** GET, HEAD and OPTIONS: requests that must not change data. */
	public function isSafe() {
		return in_array($this->method, array('GET', 'HEAD', 'OPTIONS'), true);
	}

	private static function normalizePath($path) {
		return trim(preg_replace('#/+#', '/', $path) ?? '', '/');
	}
}
