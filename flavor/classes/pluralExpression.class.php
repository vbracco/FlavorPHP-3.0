<?php 
/* 	===========================
	FlavorPHP 3.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 3.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php

/**
 * Evaluates the "plural=" expression of a gettext Plural-Forms header, such as
 * (n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2),
 * with C precedence and a right-associative ?: operator. It accepts only n, integers,
 * parentheses and the operators ?: || && == != < > <= >= + - * / % and !, so a
 * translation file can never run PHP code.
 */
class pluralExpression {

	/** @var array<int, string> */
	private $tokens = array();
	private $position = 0;
	private $n = 0;

	public function __construct($expression) {
		if (!preg_match_all('/\s*(\d+|n|\|\||&&|==|!=|<=|>=|[?:<>+\-*\/%!()])\s*/A', (string) $expression, $matches)
			|| implode('', $matches[0]) !== (string) $expression) {
			throw new InvalidArgumentException('Invalid plural expression');
		}
		$this->tokens = $matches[1];
	}

	public function evaluate($n) {
		$this->n = (int) $n;
		$this->position = 0;
		$value = $this->ternary();
		if ($this->position !== count($this->tokens)) {
			throw new InvalidArgumentException('Invalid plural expression');
		}
		return $value;
	}

	private function peek() {
		return isset($this->tokens[$this->position]) ? $this->tokens[$this->position] : null;
	}

	private function expect($token) {
		if ($this->peek() !== $token) {
			throw new InvalidArgumentException('Invalid plural expression');
		}
		$this->position++;
	}

	private function ternary() {
		$condition = $this->logicalOr();
		if ($this->peek() !== '?') {
			return $condition;
		}
		$this->position++;
		$then = $this->ternary();
		$this->expect(':');
		$else = $this->ternary();
		return $condition ? $then : $else;
	}

	private function logicalOr() {
		$value = $this->logicalAnd();
		while ($this->peek() === '||') {
			$this->position++;
			$right = $this->logicalAnd();
			$value = ($value || $right) ? 1 : 0;
		}
		return $value;
	}

	private function logicalAnd() {
		$value = $this->equality();
		while ($this->peek() === '&&') {
			$this->position++;
			$right = $this->equality();
			$value = ($value && $right) ? 1 : 0;
		}
		return $value;
	}

	private function equality() {
		$value = $this->relational();
		while (in_array($this->peek(), array('==', '!='), true)) {
			$operator = $this->tokens[$this->position++];
			$right = $this->relational();
			$value = ($operator === '==') ? (int) ($value == $right) : (int) ($value != $right);
		}
		return $value;
	}

	private function relational() {
		$value = $this->additive();
		while (in_array($this->peek(), array('<', '>', '<=', '>='), true)) {
			$operator = $this->tokens[$this->position++];
			$right = $this->additive();
			switch ($operator) {
				case '<': $value = (int) ($value < $right); break;
				case '>': $value = (int) ($value > $right); break;
				case '<=': $value = (int) ($value <= $right); break;
				default: $value = (int) ($value >= $right);
			}
		}
		return $value;
	}

	private function additive() {
		$value = $this->multiplicative();
		while (in_array($this->peek(), array('+', '-'), true)) {
			$operator = $this->tokens[$this->position++];
			$right = $this->multiplicative();
			$value = ($operator === '+') ? $value + $right : $value - $right;
		}
		return $value;
	}

	private function multiplicative() {
		$value = $this->unary();
		while (in_array($this->peek(), array('*', '/', '%'), true)) {
			$operator = $this->tokens[$this->position++];
			$right = $this->unary();
			if ($operator === '*') {
				$value = $value * $right;
			} elseif ($right == 0) {
				throw new InvalidArgumentException('Division by zero in plural expression');
			} else {
				$value = ($operator === '/') ? intdiv($value, $right) : $value % $right;
			}
		}
		return $value;
	}

	private function unary() {
		$token = $this->peek();
		if ($token === '!') {
			$this->position++;
			return $this->unary() ? 0 : 1;
		}
		if ($token === '-') {
			$this->position++;
			return -$this->unary();
		}
		return $this->primary();
	}

	private function primary() {
		$token = $this->peek();
		if ($token === null) {
			throw new InvalidArgumentException('Invalid plural expression');
		}
		$this->position++;
		if ($token === 'n') {
			return $this->n;
		}
		if (ctype_digit($token)) {
			return (int) $token;
		}
		if ($token === '(') {
			$value = $this->ternary();
			$this->expect(')');
			return $value;
		}
		throw new InvalidArgumentException('Invalid plural expression');
	}
}
?>
