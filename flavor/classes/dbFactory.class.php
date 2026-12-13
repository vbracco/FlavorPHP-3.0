<?php 
/* 	===========================
	FlavorPHP 2.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 2.0 is a free software licensed under the MIT license	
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
		try {
			switch ($strategy) {
				case 'mysqli' :
					$this->strategy = mysqli_db::getInstance();
					break;
			}
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function query($sql) {
		try {
			return $this->strategy->query($sql);
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	/**
	 * @param array<int, mixed> $params
	 */
	public function execute($sql, array $params = array()) {
		try {
			return $this->strategy->execute($sql, $params);
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}

	public function quoteIdentifier($name) {
		return $this->strategy->quoteIdentifier($name);
	}

	/**
	 * @deprecated Use execute() with parameters.
	 */
	public function buildArray($query, $assoc_ary = false) {
		try {
			return $this->strategy->buildArray($query, $assoc_ary);
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function fetchRow() {
		try {
			return $this->strategy->fetchRow();
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}	
	
	public function rowSeek($rowNum) {
		try {
			return $this->strategy->rowSeek($rowNum);
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function lastId() {
		try {
			return $this->strategy->lastId();
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function nextId($table, $primary) {
		try {
			return $this->strategy->nextId($table, $primary);
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function numRows() {
		try {
			return $this->strategy->numRows();
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function affectedRows() {
		try {
			return $this->strategy->affectedRows();
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function sql_escape($msg) {
		try {
			return $this->strategy->sql_escape($msg);
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}
	
	public function close() {
		try {
			return $this->strategy->close();
		} catch(Exception $e) {
			echo $e->getMessage();
			exit();
		}
	}	
}
?>