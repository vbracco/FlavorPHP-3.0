<?php
/* 	===========================
	FlavorPHP 3.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 3.0 is a free software licensed under the MIT license
	============================ */
?>
<?php

/**
 * Cleans user HTML (comments, posts) so it can be shown without running scripts.
 *
 * It parses the HTML and rebuilds it from an allowlist: only the listed tags and
 * attributes are kept, links and images may only point to http, https, mailto or
 * relative URLs, and script-like elements are removed with their content. Other
 * tags are dropped but their text is kept.
 *
 * For plain text use e() instead: it escapes everything.
 */
class security extends singleton {

	const STRICT_TAGS = array('blockquote', 'code', 'em', 'i', 'strong', 'b', 'a', 'br');
	const DEFAULT_TAGS = array('p', 'ol', 'ul', 'li', 'a', 'abbr', 'acronym', 'blockquote', 'code', 'pre', 'em', 'i', 'strong', 'b', 'del', 'br', 'span', 'div', 'img');

	// Allowed attributes per tag. No tag keeps any other attribute (no on*, style, class...).
	const ATTRIBUTES = array(
		'a' => array('href', 'title'),
		'img' => array('src', 'alt', 'title', 'width', 'height'),
		'abbr' => array('title'),
		'acronym' => array('title'),
	);
	const URL_ATTRIBUTES = array('href', 'src');

	// Elements removed together with everything inside them.
	const DROP_WITH_CONTENT = array('script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'template', 'noscript', 'textarea', 'title', 'xmp', 'svg', 'math', 'head', 'select', 'option');

	public static function getInstance($class = null) {
		return parent::getInstance(static::class);
	}

	/**
	 * @param mixed $source a string, or an array whose string values are cleaned
	 * @param bool $strict allow only blockquote, code, em, i, strong, b, a and br
	 * @return mixed
	 */
	public function clean($source, $strict=false) {
		$allowed = $strict ? self::STRICT_TAGS : self::DEFAULT_TAGS;
		if (is_array($source)) {
			foreach($source as $key => $value) {
				if (is_string($value)) $source[$key] = $this->sanitize($value, $allowed);
			}
			return $source;
		} else if (is_string($source)) {
			return $this->sanitize($source, $allowed);
		} else {
			return $source;
		}
	}

	/**
	 * @param array<int, string> $allowed
	 */
	private function sanitize($html, array $allowed) {
		if (trim($html) === '') {
			return $html;
		}

		$document = new DOMDocument('1.0', 'UTF-8');
		$previous = libxml_use_internal_errors(true);
		$document->loadHTML(
			'<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div>'.$html.'</div></body></html>',
			LIBXML_NONET
		);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		$body = $document->getElementsByTagName('body')->item(0);
		$root = $body ? $body->firstChild : null;
		if (!$root) {
			return '';
		}

		$this->cleanChildren($root, $allowed);

		$output = '';
		foreach ($root->childNodes as $child) {
			$output .= $document->saveHTML($child);
		}
		return $output;
	}

	/**
	 * @param array<int, string> $allowed
	 */
	private function cleanChildren(DOMNode $parent, array $allowed) {
		// Copy the list first: it changes while nodes are removed.
		$children = array();
		foreach ($parent->childNodes as $child) {
			$children[] = $child;
		}

		foreach ($children as $child) {
			if ($child instanceof DOMText) {
				continue;
			}
			if (!$child instanceof DOMElement) {
				// Comments, processing instructions, CDATA.
				$parent->removeChild($child);
				continue;
			}

			$tag = strtolower($child->nodeName);
			if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
				$parent->removeChild($child);
				continue;
			}

			$this->cleanChildren($child, $allowed);

			if (!in_array($tag, $allowed, true)) {
				// Unknown tag: keep its (already cleaned) content.
				while ($child->firstChild) {
					$parent->insertBefore($child->firstChild, $child);
				}
				$parent->removeChild($child);
				continue;
			}

			$this->cleanAttributes($child, $tag);
		}
	}

	private function cleanAttributes(DOMElement $element, $tag) {
		$allowedAttributes = isset(self::ATTRIBUTES[$tag]) ? self::ATTRIBUTES[$tag] : array();

		$names = array();
		foreach ($element->attributes as $attribute) {
			$names[] = $attribute->nodeName;
		}

		foreach ($names as $name) {
			$lower = strtolower($name);
			if (!in_array($lower, $allowedAttributes, true)) {
				$element->removeAttribute($name);
				continue;
			}
			if (in_array($lower, self::URL_ATTRIBUTES, true) && !$this->isSafeUrl($element->getAttribute($name))) {
				$element->removeAttribute($name);
			}
		}

		if ($tag === 'a' && $element->hasAttribute('href')) {
			$element->setAttribute('rel', 'nofollow noopener');
		}
	}

	private function isSafeUrl($url) {
		// Browsers ignore control characters and whitespace inside the scheme ("java\tscript:").
		$url = preg_replace('/[\x00-\x20\x7F]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		if ($url === '' || $url === null) {
			return false;
		}
		if (!preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $scheme)) {
			return true; // relative URL: no scheme
		}
		return in_array(strtolower($scheme[1]), array('http', 'https', 'mailto'), true);
	}
}
?>
