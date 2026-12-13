<?php

namespace Flavor\Http;

use RuntimeException;

/**
 * Ends the action with a ready response. render(), redirect() and response() throw it,
 * so the code after them does not run, as in FlavorPHP 3.0, where they called exit().
 * The router catches it; it is not an error.
 */
class ResponseException extends RuntimeException {

	/** @var Response */
	private $response;

	public function __construct(Response $response) {
		parent::__construct('Response ready');
		$this->response = $response;
	}

	public function getResponse() {
		return $this->response;
	}
}
