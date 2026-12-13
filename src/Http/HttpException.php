<?php

namespace Flavor\Http;

use RuntimeException;
use Throwable;

/**
 * Stops the request with an HTTP error: throw new HttpException(404). The error
 * middleware turns it into a response; app/views/errors/<status>.php is used when it
 * exists. The message is shown to the visitor, so never put internal details in it.
 */
class HttpException extends RuntimeException {

	/** @var array<string, string> */
	private $headers;

	/** @param array<string, string> $headers */
	public function __construct($status, $message = '', array $headers = array(), ?Throwable $previous = null) {
		parent::__construct((string) $message, (int) $status, $previous);
		$this->headers = $headers;
	}

	public function getStatusCode() {
		return $this->getCode();
	}

	/** @return array<string, string> */
	public function getHeaders() {
		return $this->headers;
	}
}
