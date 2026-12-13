<?php

namespace Flavor\View\Template;

/**
 * Compiles a template to PHP code. The code never contains the values given to the
 * template: it reads them at run time from the array $v, so a value can never become
 * code, and the compiled file can be cached and reused for any values.
 *
 *   {name} {list.key}            the value, escaped for HTML; the tag stays as text
 *                                when there is no such printable value
 *   {$name} {$list.key} {$a.b.c} the value, escaped for HTML
 *   ...|raw                      without escaping, for trusted HTML: {body|raw}
 *   {__("Text")}                 the translation of Text
 *   {if $a == 1} {elseif ...} {else} {/if}
 *   {block $items as $item} ... {/block}, {block $items as $key=>$item}
 *   {header Content-Type: text/plain}
 *   {helper::html->linkTo("Home", "")}   html and l10n helpers only
 *
 * The conditions of {if}, {block} and the arguments of {helper} are PHP written by the
 * developer: $name and $list.key in them read template values.
 */
class Compiler {

	private const TAG = '/
		\{(?:if|elseif|block|header)\s(?:[^{}]|\{[^{}]*\})*\}
		| \{helper::(?:[^{}]|\{[^{}]*\})*\}
		| \{(?:else|\/if|\/block)\}
		| \{__\(\s*(?:"[^"]*"|\'[^\']*\')\s*\)\}
		| \{\$[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+){0,2}(?:\|raw)?\}
		| \{[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+)?(?:\|raw)?\}
	/x';

	public function compile($source) {
		$code = array();
		$depth = 0;
		$offset = 0;
		preg_match_all(self::TAG, (string) $source, $matches, PREG_OFFSET_CAPTURE);
		foreach ($matches[0] as $match) {
			list($tag, $position) = $match;
			if ($position > $offset) {
				$code[] = 'echo '.var_export(substr($source, $offset, $position - $offset), true).';';
			}
			$offset = $position + strlen($tag);
			$code[] = $this->tag($tag, $depth);
		}
		if ($offset < strlen($source)) {
			$code[] = 'echo '.var_export(substr($source, $offset), true).';';
		}
		if ($depth !== 0) {
			throw new TemplateException('A {if} or {block} is not closed');
		}
		return "<?php\n".implode("\n", array_filter($code, static fn ($line) => $line !== ''))."\n";
	}

	private function tag($tag, &$depth) {
		$body = substr($tag, 1, -1);

		if ($body === 'else') {
			return '} else {';
		}
		if ($body === '/if' || $body === '/block') {
			if (--$depth < 0) {
				throw new TemplateException('{'.$body.'} without its opening tag');
			}
			return '}';
		}
		if (preg_match('/^if\s(.+)$/s', $body, $m)) {
			$depth++;
			return 'if ('.$this->expression($m[1]).') {';
		}
		if (preg_match('/^elseif\s(.+)$/s', $body, $m)) {
			return '} elseif ('.$this->expression($m[1]).') {';
		}
		if (preg_match('/^block\s(.+)\sas\s+\$([A-Za-z0-9_]+)\s*=>\s*\$([A-Za-z0-9_]+)\s*$/s', $body, $m)) {
			$depth++;
			return 'foreach ((array) ('.$this->expression($m[1]).') as $v['.var_export($m[2], true).'] => $v['.var_export($m[3], true).']) {';
		}
		if (preg_match('/^block\s(.+)\sas\s+\$([A-Za-z0-9_]+)\s*$/s', $body, $m)) {
			$depth++;
			return 'foreach ((array) ('.$this->expression($m[1]).') as $v['.var_export($m[2], true).']) {';
		}
		if (preg_match('/^header\s(.+)$/s', $body, $m)) {
			return 'header('.$this->interpolate(trim($m[1])).');';
		}
		if (preg_match('/^helper::(\w+)->(\w+)\((.*)\)$/s', $body, $m)) {
			if (!in_array($m[1], array('html', 'l10n'), true)) {
				return '';
			}
			$arguments = trim($m[3]) === '' ? '' : $this->expression($m[3]);
			return 'echo $this->helper('.var_export($m[1], true).')->'.$m[2].'('.$arguments.');';
		}
		if (preg_match('/^__\(\s*(?:"([^"]*)"|\'([^\']*)\')\s*\)$/', $body, $m)) {
			$text = $m[1] !== '' ? $m[1] : ($m[2] ?? '');
			return 'echo $this->translate('.var_export($text, true).');';
		}
		if (preg_match('/^\$([A-Za-z0-9_.]+?)(\|raw)?$/', $body, $m)) {
			$value = $this->access(explode('.', $m[1]));
			return 'echo $this->'.(isset($m[2]) ? 'raw' : 'escape').'('.$value.');';
		}
		if (preg_match('/^([A-Za-z0-9_]+)(?:\.([A-Za-z0-9_]+))?(\|raw)?$/', $body, $m)) {
			return 'echo $this->text($v, '.var_export($m[1], true).', '.(isset($m[2]) && $m[2] !== '' ? var_export($m[2], true) : 'null')
				.', '.(isset($m[3]) ? 'true' : 'false').', '.var_export($tag, true).');';
		}
		return 'echo '.var_export($tag, true).';';
	}

	/**
	 * PHP code of a condition or of helper arguments: {name}, {list.key}, $name and
	 * $list.key read template values.
	 */
	private function expression($expression) {
		$expression = preg_replace_callback('/\{([A-Za-z0-9_]+)(?:\.([A-Za-z0-9_]+))?\}/', function ($m) {
			return $this->access(isset($m[2]) ? array($m[1], $m[2]) : array($m[1]));
		}, $expression);
		return preg_replace_callback('/\$(?!this\b)([A-Za-z_][A-Za-z0-9_]*)((?:\.[A-Za-z0-9_]+)*)/', function ($m) {
			return $this->access(array_merge(array($m[1]), array_filter(explode('.', $m[2]), static fn ($key) => $key !== '')));
		}, $expression);
	}

	/** A string expression for text with {name} values in it, such as a header. */
	private function interpolate($text) {
		$parts = preg_split('/\{([A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+)?)\}/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
		$code = array();
		foreach ($parts as $i => $part) {
			if ($i % 2) {
				$code[] = '(string) '.$this->access(explode('.', $part));
			} elseif ($part !== '') {
				$code[] = var_export($part, true);
			}
		}
		return $code ? implode('.', $code) : "''";
	}

	/** @param array<int, string> $keys */
	private function access(array $keys) {
		$code = '$v';
		foreach ($keys as $key) {
			$code .= '['.var_export($key, true).']';
		}
		return '('.$code.' ?? null)';
	}
}
