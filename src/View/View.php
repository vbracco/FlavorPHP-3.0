<?php

namespace Flavor\View;

use Exception;
use Flavor\Container\Container;
use Flavor\Helper\Ajax;
use Flavor\Helper\Html;
use Flavor\Http\Cookie;
use Flavor\Http\Session;
use Flavor\I18n\L10n;
use Flavor\Support\Registry;
use Flavor\View\Template\Engine;

class View {

	protected $vars = array();
	protected $layout = "default";
	protected $registry;
	protected $html;	
	protected $ajax;
	protected $path;
	protected $session;
	protected $cookie;
	protected $l10n;
	/** @var Engine */
	protected $engine;

	/**
	 * The container passes every argument. An appviews class with its own constructor
	 * can call parent::__construct() without them: they come from the default container.
	 */
	public function __construct(?Registry $registry = null, ?Html $html = null, ?Session $session = null, ?Cookie $cookie = null, ?Ajax $ajax = null, ?L10n $l10n = null, ?Engine $engine = null) {
		$container = Container::getDefault();
		$this->registry = $registry ?? $container->get(Registry::class);
		$this->path = $this->registry["path"];
		$this->html = $html ?? $container->get(Html::class);
		$this->session = $session ?? $container->get(Session::class);
		$this->cookie = $cookie ?? $container->get(Cookie::class);
		$this->ajax = $ajax ?? $container->get(Ajax::class);
		$this->l10n = $l10n ?? $container->get(L10n::class);
		$this->engine = $engine ?? $container->get(Engine::class);
	}
	
	public function __set($name, $value){
		if (isset($this->vars[$name]) == true) {
			throw new Exception("Unable to set view '".$name."'. Already set.");
		}

		$this->vars[$name] = $value;
	}

	public function remove($name) {
		unset($this->vars[$name]);
		return true;
	}
	
	public function setlayout($name) {
		$this->layout = $name;
	}
	
	public function renderElement($name) {
		echo $this->fetch($name, "element");
	}

	public function fetch($name, $type = NULL) {
		
		if ($type == "element") {
			$path = Absolute_Path.APPDIR.DIRSEP."views".DIRSEP."elements".DIRSEP.$name.".php";
			$errorMsg = "The <strong>element</strong> '<em>".$name."</em>' does not exist.";
		} elseif ($type == "layout") {
			$path = Absolute_Path.APPDIR.DIRSEP."views".DIRSEP."layouts".DIRSEP.$this->layout.".php";			
			$errorMsg = "The <strong>layout</strong> '<em>".$this->layout."</em>' does not exist.";
		} else {
			$route = explode(".", $name);
			$path = Absolute_Path.APPDIR.DIRSEP."views".DIRSEP.$route[0].DIRSEP.$route[1].".php";
			$errorMsg = "The <strong>view</strong> '<em>".$name."</em>' does not exist.";
		}

		if (file_exists($path)) {
			return $this->renderFile($path, $this->vars);
		}
		// A .htm template instead of a .php view: values escaped unless |raw.
		$template = substr($path, 0, -4).".htm";
		if (file_exists($template)) {
			return $this->engine->render($template, $this->vars);
		}
		throw new Exception("FlavorPHP error: ". $errorMsg);
	}

	/**
	 * Includes a view with its variables in a scope of its own, so a variable named like
	 * a local of fetch() (path, name...) can never change which file is included.
	 *
	 * @param array<string, mixed> $__flavorVars
	 */
	protected function renderFile($__flavorFile, array $__flavorVars) {
		extract($__flavorVars, EXTR_SKIP);
		ob_start();
		try {
			include $__flavorFile;
		} finally {
			$contents = ob_get_clean();
		}
		return $contents;
	}

	/**
	 * Escapes a value for HTML. In views: <?php echo $this->escape($title); ?> or e($title).
	 */
	public function escape($value) {
		return e($value);
	}

	public function fixNewlinesForCleanHtml($fixthistext) {
		$fixthistext_array = explode("\n", $fixthistext);
		$fixedtext_array = array();
		foreach ($fixthistext_array as $unfixedtextkey => $unfixedtextvalue) {
			if (!preg_match("/^(\s)*$/", $unfixedtextvalue)) {
				$fixedtextvalue = preg_replace("/>(\s|\t)*</U", ">\n<", $unfixedtextvalue);
				$fixedtext_array[$unfixedtextkey] = $fixedtextvalue;
			}
		}
		return implode("\n", $fixedtext_array);
	}
	
	public function cleanHtmlCode($uncleanhtml) {
		$indent = "    ";
		$fixed_uncleanhtml =  $this->fixNewlinesForCleanHtml($uncleanhtml);
		$uncleanhtml_array = explode("\n", $fixed_uncleanhtml);
		$indentlevel = 0;
		foreach ($uncleanhtml_array as $uncleanhtml_key => $currentuncleanhtml) {
			$currentuncleanhtml = preg_replace("/\t+/", "", $currentuncleanhtml);
			$currentuncleanhtml = preg_replace("/^\s+/", "", $currentuncleanhtml);			
			$replaceindent = "";
			for ($o = 0; $o < $indentlevel; $o++) {
				$replaceindent .= $indent;
			}
			if (preg_match("/<(.+)\/>/", $currentuncleanhtml)) { 
				$cleanhtml_array[$uncleanhtml_key] = $replaceindent.$currentuncleanhtml;
			} else if (preg_match("/<!(.*)>/", $currentuncleanhtml)) { 
				$cleanhtml_array[$uncleanhtml_key] = $replaceindent.$currentuncleanhtml;
			} else if (preg_match("/<[^\/](.*)>/", $currentuncleanhtml) && preg_match("/<\/(.*)>/", $currentuncleanhtml)) { 
				$cleanhtml_array[$uncleanhtml_key] = $replaceindent.$currentuncleanhtml;
			} else if (preg_match("/<\/(.*)>/", $currentuncleanhtml) || preg_match("/^(\s|\t)*\}{1}(\s|\t)*$/", $currentuncleanhtml)) {
				$indentlevel--;
				$replaceindent = "";
				for ($o = 0; $o < $indentlevel; $o++) {
					$replaceindent .= $indent;
				}				
				$cleanhtml_array[$uncleanhtml_key] = $replaceindent.$currentuncleanhtml;
			} else if ((preg_match("/<[^\/](.*)>/", $currentuncleanhtml) && !preg_match("/<(link|meta|base|br|img|hr)(.*)>/", $currentuncleanhtml)) || preg_match("/^(\s|\t)*\{{1}(\s|\t)*$/", $currentuncleanhtml)) {
				$cleanhtml_array[$uncleanhtml_key] = $replaceindent.$currentuncleanhtml;				
				$indentlevel++;
				$replaceindent = "";
				for ($o = 0; $o < $indentlevel; $o++) {
					$replaceindent .= $indent;
				}
			} else {
				$cleanhtml_array[$uncleanhtml_key] = $replaceindent.$currentuncleanhtml;
			}
		}
		return implode("\n", $cleanhtml_array);	
	}

}
