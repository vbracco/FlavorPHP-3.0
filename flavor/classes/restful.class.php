<?php 
/* 	===========================
	FlavorPHP 3.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 3.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php
abstract class restful extends controller {

	protected $method = "";
	protected $file = NULL;
	/**
	 * Origins allowed to call this API from a browser on another site (CORS), for example
	 * array('https://app.example.com'). Empty: only the same site. Avoid '*' for APIs
	 * that use the session cookie.
	 * @var array<int, string>
	 */
	protected $corsOrigins = array();

	public function __construct() {
		parent::__construct();
	}

	/**
	 * API clients that do not send the session cookie cannot be the target of CSRF, so
	 * they need no token. Requests that carry the session cookie (a browser that is
	 * logged in) must send the X-CSRF-Token header, like any other controller.
	 */
	protected function isValidCsrfRequest() {
		if (!isset($_COOKIE[session_name()])) {
			return true;
		}
		return parent::isValidCsrfRequest();
	}

    public function index($id = NULL) {
		$this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($this->method == 'POST' && array_key_exists('HTTP_X_HTTP_METHOD', $_SERVER)) {
            if ($_SERVER['HTTP_X_HTTP_METHOD'] == 'DELETE') {
                $this->method = 'DELETE';
            } else if ($_SERVER['HTTP_X_HTTP_METHOD'] == 'PUT') {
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
				$this->file = file_get_contents("php://input");
                $this->put($id);
            	break;
            case 'DELETE':
                $this->delete($id);
            	break;
			default:
				$this->response('Invalid HTTP Method', 405);
				break;
        }
    }
	
	protected function response($data, $status = 200, $contentType = "application/json") {
        $this->sendCorsHeaders();
        header("Content-Type: ".$contentType);
        http_response_code((int) $status);
        if ($contentType == "application/json")
        {
            echo json_encode($data);
        } else {
            echo $data;
        }
        die();
    }
	
	
	protected function sendCorsHeaders() {
		$origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
		foreach ($this->corsHeaders($origin) as $header) {
			header($header);
		}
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
?>