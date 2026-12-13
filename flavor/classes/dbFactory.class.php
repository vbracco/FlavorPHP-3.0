<?php 
/* 	===========================
	FlavorPHP 3.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 3.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php

class dbFactory {

	private $strategy = NULL;
	
	const DEFAULT_ENGINE = 'mysqli';

	public function __construct($strategy = self::DEFAULT_ENGINE) {
		$strategy = strtolower(trim((string) $strategy));
		if ($strategy === '') {
			$strategy = self::DEFAULT_ENGINE;
		}
		// The legacy ext/mysql driver was removed in PHP 7.0.
		// Configs that still say 'mysql' are served by the mysqli driver.
		if ($strategy === 'mysql') {
			$strategy = 'mysqli';
		}
		// Only MySQL / MariaDB through mysqli is available.
		$dbm = array('mysqli');
		if (!in_array($strategy,$dbm)) {
			throw new Exception('Invalid parameter for Data Base Strategy');
		}
		// A connection error is thrown as an exception: errorHandler shows it only in debug mode.
		$this->strategy = mysqli_db::getInstance();
	}
	
	public function query($sql) {
		return $this->strategy->query($sql);
	}
	
	/**
	 * @param array<int, mixed> $params
	 */
	public function execute($sql, array $params = array()) {
		return $this->strategy->execute($sql, $params);
	}

	public function quoteIdentifier($name) {
		return $this->strategy->quoteIdentifier($name);
	}

	/**
	 * @deprecated Use execute() with parameters.
	 */
	public function buildArray($query, $assoc_ary = false) {
		return $this->strategy->buildArray($query, $assoc_ary);
	}
	
	public function fetchRow() {
		return $this->strategy->fetchRow();
	}	
	
	public function rowSeek($rowNum) {
		return $this->strategy->rowSeek($rowNum);
	}
	
	public function lastId() {
		return $this->strategy->lastId();
	}
	
	public function nextId($table, $primary) {
		return $this->strategy->nextId($table, $primary);
	}
	
	public function numRows() {
		return $this->strategy->numRows();
	}
	
	public function affectedRows() {
		return $this->strategy->affectedRows();
	}
	
	public function sql_escape($msg) {
		return $this->strategy->sql_escape($msg);
	}
	
	public function close() {
		return $this->strategy->close();
	}	
}
?>