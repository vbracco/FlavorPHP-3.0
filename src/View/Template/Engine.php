<?php

namespace Flavor\View\Template;

use Flavor\Cache\Cache;
use Flavor\Helper\Html;
use Flavor\I18n\L10n;

/**
 * Renders templates. Each template is compiled once to a PHP file in
 * <cache>/templates/ and compiled again only when the template changes, so a request
 * runs plain PHP (cached by OPcache) instead of parsing the template with eval().
 */
class Engine {

	/** Bump it when the compiler changes, so old compiled files are not used. */
	public const VERSION = 1;

	/** @var Html */
	private $html;
	/** @var L10n */
	private $l10n;
	/** @var string */
	private $cacheDir;
	/** @var Compiler */
	private $compiler;

	public function __construct(Html $html, L10n $l10n, ?string $cacheDir = null) {
		$this->html = $html;
		$this->l10n = $l10n;
		$this->cacheDir = $cacheDir ?? Cache::root().DIRECTORY_SEPARATOR.'templates';
		$this->compiler = new Compiler();
	}

	/**
	 * @param array<string, mixed> $vars
	 */
	public function render($file, array $vars) {
		$compiled = $this->compiled((string) $file);
		return (new Runtime($this->html, $this->l10n))->run($compiled, $vars);
	}

	/** The compiled PHP file of $file, compiling it when it is missing or older. */
	public function compiled($file) {
		$source = realpath($file);
		if ($source === false || !is_file($source)) {
			throw new TemplateException('Template not found: '.basename($file));
		}
		$compiled = $this->cacheDir.DIRECTORY_SEPARATOR.hash('sha256', self::VERSION."\0".$source).'.php';
		clearstatcache(true, $compiled);
		if (is_file($compiled) && filemtime($compiled) >= filemtime($source)) {
			return $compiled;
		}

		$code = $this->compiler->compile((string) file_get_contents($source));
		if (!is_dir($this->cacheDir) && !@mkdir($this->cacheDir, 0700, true) && !is_dir($this->cacheDir)) {
			throw new TemplateException('The template cache directory could not be created');
		}
		$temporary = $compiled.'.'.bin2hex(random_bytes(8)).'.tmp';
		if (@file_put_contents($temporary, $code, LOCK_EX) === false || !@chmod($temporary, 0600) || !@rename($temporary, $compiled)) {
			@unlink($temporary);
			throw new TemplateException('The compiled template could not be written');
		}
		if (function_exists('opcache_invalidate')) {
			@opcache_invalidate($compiled, true);
		}
		return $compiled;
	}
}
