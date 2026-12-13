<?php

namespace Flavor\Controller;

use Flavor\Container\Container;
use Flavor\Debug;
use Flavor\Helper\Ajax;
use Flavor\Helper\Html;
use Flavor\Helper\Pagination;
use Flavor\Http\Cookie;
use Flavor\Http\HttpException;
use Flavor\Http\Request;
use Flavor\Http\Response;
use Flavor\Http\ResponseException;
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
	/** @var Request */
	public $request;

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
		// The router stores the request it is handling; without one (a test, a script), PHP's own.
		$this->request = $container->has('request') ? $container->get('request') : Request::fromGlobals((string) $this->path);
		if ($this->request->getMethod() == "POST") {
			$this->data = (array) $this->request->getParsedBody();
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
		if ($this->request->isSafe()) {
			return true;
		}
		$body = $this->request->getParsedBody();
		$token = $body[Session::CSRF_KEY] ?? ($this->request->hasHeader("X-CSRF-Token") ? $this->request->getHeaderLine("X-CSRF-Token") : null);
		return $this->session->isValidCsrfToken($token);
	}

	protected function rejectCsrf() {
		throw new HttpException(403, "Invalid or missing CSRF token. Reload the page and try again.");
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
		throw new ResponseException(Response::redirect($url));
	}
	
	public function render($view=NULL) {
		if($this->html->type == "views"){
			if (is_null($view)) {
				$view = $this->action;
			}
			$this->beforeRender();
			$this->view->content_for_layout = $this->view->fetch($this->controllerName().".".$view);
			$this->view->title_for_layout = $this->tfl;
			$html = $this->showDebug().$this->view->fetch("", "layout");
			$this->afterRender();
			$this->debug->clearLogs();
			throw new ResponseException(Response::html($html));
		}else{
			$this->renderTheme($this->html->type);
		}
	}
	
	public function renderTheme($theme,$file='index.htm'){
		$this->beforeRender();
		$path = Absolute_Path.APPDIR.DIRSEP.$theme.DIRSEP."$file";
		$html = $this->themes->fetch($path);
		$this->afterRender();
		throw new ResponseException(Response::html($html));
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
		return $this->request->isAjax();
	} 
	
}
