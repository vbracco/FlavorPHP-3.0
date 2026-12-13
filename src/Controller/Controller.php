<?php

namespace Flavor\Controller;

use Flavor\Container\Container;
use Flavor\Debug;
use Flavor\Helper\Ajax;
use Flavor\Helper\Html;
use Flavor\Helper\Pagination;
use Flavor\Http\Cookie;
use Flavor\Http\Session;
use Flavor\I18n\L10n;
use Flavor\Support\Registry;
use Flavor\View\Theme;

abstract class Controller {
		
	protected $registry;
	protected $session;
	protected $cookie;
	protected $pagination;
	protected $l10n;
	protected $html;	
	protected $ajax;
	protected $themes;
	protected $view;
	protected $path;
	protected $tfl= "";
	protected $debug;
	/**
	 * Requests that can change data (POST, PUT, PATCH, DELETE) must carry this session's
	 * CSRF token, in the _csrf_token field (html->form() adds it) or the X-CSRF-Token
	 * header. Turn it off only in a controller whose requests never rely on the session cookie.
	 */
	protected $csrfProtection = true;
	public $action;
	public $params;
	public $data;
	public $isAjax;

	/**
	 * The router builds controllers through the container, which passes itself here.
	 * A controller with its own constructor can call parent::__construct() without it:
	 * the default container is used.
	 */
	public function __construct(?Container $container = null) {
		$container = $container ?? Container::getDefault();
		$this->registry = $container->get(Registry::class);
		$this->session = $container->get(Session::class);
		$this->cookie = $container->get(Cookie::class);
		$this->view = $container->get('views');
		$this->themes = $container->get(Theme::class);
		$this->path = $container->get('path');
		$this->debug = $container->get(Debug::class);
		$this->l10n = $container->get(L10n::class);
		$this->html = $container->get(Html::class);
		$this->ajax = $container->get(Ajax::class);
		$this->pagination = $container->get(Pagination::class);
		if (($_SERVER["REQUEST_METHOD"] ?? "GET") == "POST") {
			$this->data = $_POST;
			unset($this->data[Session::CSRF_KEY]);
		} else {
			$this->data = NULL;
		}
		$this->isAjax = $this->isAjax();

		if ($this->csrfProtection && !$this->isValidCsrfRequest()) {
			$this->rejectCsrf();
		}
	}

	/**
	 * Safe methods (GET, HEAD, OPTIONS) always pass; the others need the session's CSRF token.
	 */
	protected function isValidCsrfRequest() {
		$method = strtoupper((string) ($_SERVER["REQUEST_METHOD"] ?? "GET"));
		if (in_array($method, array("GET", "HEAD", "OPTIONS"), true)) {
			return true;
		}
		$token = $_POST[Session::CSRF_KEY] ?? $_SERVER["HTTP_X_CSRF_TOKEN"] ?? null;
		return $this->session->isValidCsrfToken($token);
	}

	protected function rejectCsrf() {
		header('HTTP/1.1 403 Forbidden');
		header('Content-Type: text/plain; charset=utf-8');
		echo "403 Forbidden: invalid or missing CSRF token. Reload the page and try again.";
		exit();
	}

	abstract public function index($id=NULL);
		
	public function beforeRender() {}
	public function afterRender() {}
		
	public function redirect($url, $intern = true) { 
		$_SESSION["flavor_php_session"]["validateErrors"] = $this->registry->validateErrors;
		
		if ($intern) {
			$url = (!$this->endsWith($url, "/")) ? $url."/" : $url ;
			$url = $this->path.$url;
		} else {
			$url = $url;
		}
		header("Location: ".$url);
		exit();
	}
	
	public function render($view=NULL) {
		if($this->html->type == "views"){
			if (is_null($view)) {
				$view = $this->action;
			}
			$this->beforeRender();
			$this->view->content_for_layout = $this->view->fetch($this->controllerName().".".$view);
			$this->view->title_for_layout = $this->tfl;
			echo $this->showDebug().$this->view->fetch("", "layout");
			$this->afterRender();
			$this->debug->clearLogs();
			exit();
		}else{
			$this->renderTheme($this->html->type);
		}
	}
	
	public function renderTheme($theme,$file='index.htm'){
		$this->beforeRender();
		$path = Absolute_Path.APPDIR.DIRSEP.$theme.DIRSEP."$file";
		echo $this->themes->fetch($path);
		$this->afterRender();
		exit;
	}

	public function fetchTheme($theme,$file='index.htm'){
		$path = Absolute_Path.APPDIR.DIRSEP."themes".DIRSEP.$theme.DIRSEP."$file";
		return $this->themes->fetch($path);
	}
	
	protected function title_for_layout($str){
		$this->tfl = $str;
	}
	
	protected function controllerName(){
		$source = get_class($this);
		if(preg_match("/([a-z])([A-Z])/", $source, $reg)){
			$source = str_replace($reg[0], $reg[1]."_".strtolower($reg[2]), $source);
		}
		
		$controller = explode("_", $source);
		
		return strtolower($controller[0]);
	}
	
	protected function endsWith($str, $sub) {
		return (substr($str, strlen($str) - strlen($sub)) == $sub);
	}
	
	protected function showDebug(){
		if ($this->debug->isEnabled()) {
			return $this->debug->show();
		}else return '';
	}
	
	public function isAjax() {
		//var_dump($_SERVER);
		//die();
		return (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH']=="XMLHttpRequest");
	} 
	
}
