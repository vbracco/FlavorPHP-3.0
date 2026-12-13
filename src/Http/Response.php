<?php

namespace Flavor\Http;

/**
 * An HTTP response. It follows the names of PSR-7's ResponseInterface (getStatusCode,
 * withStatus, getHeaderLine, withHeader, withAddedHeader...) and never changes: the
 * with...() methods return a copy. send() writes it out.
 */
class Response {

	private const REASONS = array(
		200 => 'OK', 201 => 'Created', 204 => 'No Content', 301 => 'Moved Permanently', 302 => 'Found',
		303 => 'See Other', 304 => 'Not Modified', 307 => 'Temporary Redirect', 308 => 'Permanent Redirect',
		400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found',
		405 => 'Method Not Allowed', 409 => 'Conflict', 419 => 'Page Expired', 422 => 'Unprocessable Content',
		429 => 'Too Many Requests', 500 => 'Internal Server Error', 503 => 'Service Unavailable',
	);

	/** @var int */
	private $status;
	/** @var array<string, array{0: string, 1: array<int, string>}> lowercase name => [name, values] */
	private $headers = array();
	/** @var string */
	private $body;

	/** @param array<string, string|array<int, string>> $headers */
	public function __construct($body = '', $status = 200, array $headers = array()) {
		$this->body = (string) $body;
		$this->status = self::checkStatus($status);
		foreach ($headers as $name => $value) {
			$this->setHeader((string) $name, $value);
		}
	}

	public static function html($html, $status = 200) {
		return new self($html, $status, array('Content-Type' => 'text/html; charset=utf-8'));
	}

	public static function text($text, $status = 200) {
		return new self($text, $status, array('Content-Type' => 'text/plain; charset=utf-8'));
	}

	public static function json($data, $status = 200) {
		$json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
		return new self($json, $status, array('Content-Type' => 'application/json'));
	}

	public static function redirect($url, $status = 302) {
		// A Location header with a line break would let the URL add headers of its own.
		$url = str_replace(array("\r", "\n"), '', (string) $url);
		return new self('', $status, array('Location' => $url));
	}

	public function getStatusCode() {
		return $this->status;
	}

	public function getReasonPhrase() {
		return self::REASONS[$this->status] ?? '';
	}

	public function withStatus($status) {
		$copy = clone $this;
		$copy->status = self::checkStatus($status);
		return $copy;
	}

	/** @return array<string, array<int, string>> */
	public function getHeaders() {
		$headers = array();
		foreach ($this->headers as $header) {
			$headers[$header[0]] = $header[1];
		}
		return $headers;
	}

	public function hasHeader($name) {
		return isset($this->headers[strtolower((string) $name)]);
	}

	public function getHeaderLine($name) {
		return isset($this->headers[strtolower((string) $name)]) ? implode(', ', $this->headers[strtolower((string) $name)][1]) : '';
	}

	/** @param string|array<int, string> $value */
	public function withHeader($name, $value) {
		$copy = clone $this;
		$copy->setHeader((string) $name, $value);
		return $copy;
	}

	public function withAddedHeader($name, $value) {
		$copy = clone $this;
		$key = strtolower((string) $name);
		$values = isset($copy->headers[$key]) ? $copy->headers[$key][1] : array();
		$copy->setHeader((string) $name, array_merge($values, (array) $value));
		return $copy;
	}

	public function withoutHeader($name) {
		$copy = clone $this;
		unset($copy->headers[strtolower((string) $name)]);
		return $copy;
	}

	public function getBody() {
		return $this->body;
	}

	public function withBody($body) {
		$copy = clone $this;
		$copy->body = (string) $body;
		return $copy;
	}

	/**
	 * Sends the status, the headers and the body. Headers that the application already
	 * sent with header() are kept, unless this response sets the same one.
	 */
	public function send() {
		if (!headers_sent()) {
			http_response_code($this->status);
			foreach ($this->headers as $header) {
				$replace = true;
				foreach ($header[1] as $value) {
					header($header[0].': '.$value, $replace);
					$replace = false;
				}
			}
		}
		echo $this->body;
	}

	/** @param string|array<int, string> $value */
	private function setHeader($name, $value) {
		if (!preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $name)) {
			throw new \InvalidArgumentException('Invalid header name');
		}
		$values = array();
		foreach ((array) $value as $item) {
			$item = (string) $item;
			if (preg_match('/[\r\n\x00]/', $item)) {
				throw new \InvalidArgumentException('Invalid header value');
			}
			$values[] = $item;
		}
		$this->headers[strtolower($name)] = array($name, $values);
	}

	private static function checkStatus($status) {
		$status = (int) $status;
		if ($status < 100 || $status > 599) {
			throw new \InvalidArgumentException('Invalid HTTP status '.$status);
		}
		return $status;
	}
}
