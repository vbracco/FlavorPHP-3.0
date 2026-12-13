<?php

namespace Flavor\View;

use Flavor\Container\Container;
use Flavor\Helper\Html;
use Flavor\I18n\L10n;
use Flavor\View\Template\Engine;

/**
 * Theme templates (.htm files): $themes->title = 'Hola'; $themes->fetch($file).
 *
 * The syntax is described in Flavor\View\Template\Compiler. Values are escaped for HTML
 * unless the tag ends in |raw, and they are never run as code: templates are compiled
 * once to PHP that reads the values at run time.
 */
class Theme {

	protected $l10n;
	protected $html;
	protected $file;
	protected $output;
	/** @var array<string, mixed> */
	protected $vars = array();
	/** @var Engine */
	protected $engine;

	public function __construct(L10n $l10n, Html $html, ?Engine $engine = null){
		$this->l10n = $l10n;
		$this->html = $html;
		$this->engine = $engine ?? Container::getDefault()->get(Engine::class);
	}

	public function __set($name, $value){
		$this->vars[$name] = $value;
	}

	public function remove($name) {
		unset($this->vars[$name]);
		return true;
	}

	/** The template rendered with the values set so far. */
	public function fetch($file){
		$this->exec($file);
		return $this->output;
	}

	public function display($file){
		$this->exec($file);
		echo $this->output;
	}

	public function exec($file){
		$this->file = $file;
		$this->output = $this->engine->render($file, $this->vars);
	}

	/** Escapes a value for HTML. */
	public function escape($value){
		if(is_array($value)) return 'Array';
		if(is_object($value) && !method_exists($value, '__toString')) return '';
		return e($value);
	}
}
