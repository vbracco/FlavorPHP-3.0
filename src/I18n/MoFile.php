<?php

namespace Flavor\I18n;

use InvalidArgumentException;

/**
 * Reads the translations of a gettext .mo file (the binary format msgfmt writes).
 *
 * The whole catalog is read once. A missing or invalid file gives an empty catalog,
 * so every string is shown untranslated. Plural forms come from the file's
 * Plural-Forms header and are evaluated with PluralExpression, never with eval().
 */
class MoFile {

	private const MAGIC = 0x950412de;

	/** @var array<string, string> msgid (with "\0" and plural, "\4" after a context) => translation */
	private $messages = array();

	/** @var int */
	private $forms = 2;

	/** @var PluralExpression|null */
	private $plural = null;

	public function __construct(?string $file = null) {
		if ($file !== null && is_file($file) && is_readable($file)) {
			$this->parse((string) file_get_contents($file));
		}
		$this->readPluralForms($this->messages[''] ?? '');
	}

	public static function fromString(string $data): self {
		$catalog = new self();
		$catalog->parse($data);
		$catalog->readPluralForms($catalog->messages[''] ?? '');
		return $catalog;
	}

	public function translate($text) {
		$text = (string) $text;
		if ($text === '' || !isset($this->messages[$text])) {
			return $text;
		}
		$forms = explode("\0", $this->messages[$text]);
		return $forms[0] !== '' ? $forms[0] : $text;
	}

	/** The translation of $text written for $context (msgctxt). */
	public function translateInContext($context, $text) {
		$key = $context."\4".$text;
		return isset($this->messages[$key]) && $this->messages[$key] !== '' ? explode("\0", $this->messages[$key])[0] : (string) $text;
	}

	public function ngettext($single, $plural, $number) {
		$key = $single."\0".$plural;
		if (!isset($this->messages[$key])) {
			return ((int) $number == 1) ? (string) $single : (string) $plural;
		}
		$forms = explode("\0", $this->messages[$key]);
		$index = $this->pluralIndex((int) $number);
		return isset($forms[$index]) && $forms[$index] !== '' ? $forms[$index] : (((int) $number == 1) ? (string) $single : (string) $plural);
	}

	/** Which plural form (0, 1, 2...) the language uses for $number. */
	public function pluralIndex($number) {
		if ($this->plural === null) {
			return ((int) $number == 1) ? 0 : 1;
		}
		$index = (int) $this->plural->evaluate((int) $number);
		return max(0, min($this->forms - 1, $index));
	}

	public function count() {
		return count($this->messages) - (isset($this->messages['']) ? 1 : 0);
	}

	/**
	 * The format: a header of 32-bit integers (magic, revision, number of strings,
	 * offset of the originals table, offset of the translations table), then two
	 * tables of (length, offset) pairs pointing at the strings.
	 */
	private function parse($data) {
		if (strlen($data) < 28) {
			return;
		}
		$format = null;
		foreach (array('V', 'N') as $candidate) {
			if (unpack($candidate, substr($data, 0, 4))[1] === self::MAGIC) {
				$format = $candidate;
			}
		}
		if ($format === null) {
			return;
		}
		$header = unpack($format.'revision/'.$format.'count/'.$format.'originals/'.$format.'translations', substr($data, 4, 16));
		if ($header === false || ($header['revision'] >> 16) > 1) {
			return;
		}
		$size = strlen($data);
		$count = $header['count'];
		if ($count < 0 || $header['originals'] + 8 * $count > $size || $header['translations'] + 8 * $count > $size) {
			return;
		}

		$messages = array();
		for ($i = 0; $i < $count; $i++) {
			$original = $this->stringAt($data, $format, $header['originals'] + 8 * $i);
			$translation = $this->stringAt($data, $format, $header['translations'] + 8 * $i);
			if ($original === null || $translation === null) {
				return;
			}
			$messages[$original] = $translation;
		}
		$this->messages = $messages;
	}

	private function stringAt($data, $format, $entry) {
		$pair = unpack($format.'length/'.$format.'offset', substr($data, $entry, 8));
		if ($pair === false || $pair['offset'] + $pair['length'] > strlen($data)) {
			return null;
		}
		return substr($data, $pair['offset'], $pair['length']);
	}

	private function readPluralForms($header) {
		if (!preg_match('/^Plural-Forms:\s*nplurals\s*=\s*(\d+)\s*;\s*plural\s*=\s*([^;\n]+);?\s*$/mi', $header, $m)) {
			return;
		}
		$forms = (int) $m[1];
		if ($forms < 1 || $forms > 10) {
			return;
		}
		try {
			$plural = new PluralExpression(trim($m[2]));
			$plural->evaluate(1);
		} catch (InvalidArgumentException $e) {
			return;
		}
		$this->forms = $forms;
		$this->plural = $plural;
	}
}
