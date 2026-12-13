<?php

namespace Flavor\View\Template;

use Flavor\Helper\Html;
use Flavor\I18n\L10n;

/**
 * Runs a compiled template: it is $this inside the compiled code.
 *
 * @internal
 */
final class Runtime {

	/** @var Html */
	private $html;
	/** @var L10n */
	private $l10n;

	public function __construct(Html $html, L10n $l10n) {
		$this->html = $html;
		$this->l10n = $l10n;
	}

	/**
	 * @param array<string, mixed> $v the template values, the only variable the compiled code reads
	 */
	public function run($compiled, array $v) {
		ob_start();
		try {
			include $compiled;
		} finally {
			$output = (string) ob_get_clean();
		}
		return $output;
	}

	public function escape($value) {
		if (is_array($value)) {
			return 'Array';
		}
		if (is_object($value) && !method_exists($value, '__toString')) {
			return '';
		}
		return e($value);
	}

	public function raw($value) {
		if (is_array($value)) {
			return 'Array';
		}
		if (is_object($value) && !method_exists($value, '__toString')) {
			return '';
		}
		return (string) $value;
	}

	/**
	 * {name} and {list.key}: the value, or the tag itself when there is no such
	 * printable value (so CSS and JavaScript braces are left alone).
	 *
	 * @param array<string, mixed> $v
	 */
	public function text(array $v, $name, $key, $raw, $tag) {
		if (!array_key_exists($name, $v)) {
			return $tag;
		}
		$value = $v[$name];
		if ($key !== null) {
			if (!is_array($value) || !array_key_exists($key, $value)) {
				return $tag;
			}
			$value = $value[$key];
		}
		if (!(is_scalar($value) || $value === null || (is_object($value) && method_exists($value, '__toString')))) {
			return $tag;
		}
		return $raw ? (string) $value : e($value);
	}

	public function translate($text) {
		return $this->l10n->__($text);
	}

	public function helper($name) {
		return $name === 'l10n' ? $this->l10n : $this->html;
	}
}
