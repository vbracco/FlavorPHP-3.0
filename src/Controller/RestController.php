<?php

namespace Flavor\Controller;

use Exception;
use Flavor\Container\Container;
use Flavor\Http\Response;
use Flavor\Http\ResponseException;

abstract class RestController extends Controller {

	protected $method = "";
	protected $file = NULL;
	/**
	 * Origins allowed to call this API from a browser on another site (CORS), for example
	 * array('https://app.example.com'). Empty: only the same site. Avoid '*' for APIs
	 * that use the session cookie.
	 * @var array<int, string>
	 */
	protected $corsOrigins = array();

	public function __construct(?Container $container = null) {
		parent::__construct($container);
	}

	/**
	 * API clients that do not send the session cookie cannot be the target of CSRF, so
	 * they need no token. Requests that carry the session cookie (a browser that is
	 * logged in) must send the X-CSRF-Token header, like any other controller.
	 */
	protected function isValidCsrfRequest() {
		if (!isset($this->request->getCookieParams()[session_name()])) {
			return true;
		}
		return parent::isValidCsrfRequest();
	}

    public function index($id = NULL) {
		$this->method = $this->request->getMethod();
        if ($this->method == 'POST' && $this->request->hasHeader('X-HTTP-Method')) {
            if ($this->request->getHeaderLine('X-HTTP-Method') == 'DELETE') {
                $this->method = 'DELETE';
            } else if ($this->request->getHeaderLine('X-HTTP-Method') == 'PUT') {
                $this->method = 'PUT';
            } else {
                throw new Exception("Unexpected Header");
            }
        }
		
        switch ($this->method) {
            case 'GET':
                $this->get($id);
                break;
            case 'POST':
                $this->post($this->data);
            	break;
            case 'PUT':                
				$this->file = $this->request->getBody();
                $this->put($id);
            	break;
            case 'DELETE':
                $this->delete($id);
            	break;
			case 'OPTIONS':
				// CORS preflight: the headers say which origins and methods are allowed.
				$this->response('', 204, 'text/plain');
				break;
			default:
				$this->response('Invalid HTTP Method', 405);
				break;
        }
    }
	
	/**
	 * Ends the action with $data: JSON by default, or as it is for another content type.
	 */
	protected function response($data, $status = 200, $contentType = "application/json") {
		$body = $contentType == "application/json" ? json_encode($data) : (string) $data;
		$response = new Response((string) $body, (int) $status, array("Content-Type" => $contentType));
		foreach ($this->corsHeaders($this->request->getHeaderLine('Origin')) as $header) {
			list($name, $value) = explode(': ', $header, 2);
			$response = $response->withHeader($name, $value);
		}
		throw new ResponseException($response);
	}

	/**
	 * The CORS headers for a request from $origin: none unless the origin is listed
	 * in $corsOrigins (or $corsOrigins holds '*').
	 *
	 * @return array<int, string>
	 */
	protected function corsHeaders($origin) {
		if ($origin === '' || !$this->corsOrigins) {
			return array();
		}
		if (in_array('*', $this->corsOrigins, true)) {
			$headers = array("Access-Control-Allow-Origin: *");
		} elseif (in_array($origin, $this->corsOrigins, true)) {
			$headers = array("Access-Control-Allow-Origin: ".$origin, "Vary: Origin");
		} else {
			return array();
		}
		$headers[] = "Access-Control-Allow-Methods: GET, POST, PUT, DELETE";
		$headers[] = "Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-HTTP-Method";
		return $headers;
	}

	abstract protected function get($data);
    abstract protected function post($data);
    abstract protected function put($data);
    abstract protected function delete($data);
}
