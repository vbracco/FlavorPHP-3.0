<?php 
/* 	===========================
	FlavorPHP 2.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 2.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php

class mysqli_db extends singleton implements data {

	protected $connectionId;
	protected $query_result;
	protected $affected_rows = 0;
	// Prepared statements return native integers and floats; query() returns strings.
	// Rows from execute() are converted to strings so both give the same values.
	protected $stringify_rows = false;
	protected $transaction = false;
	protected $dbServer;
	protected $dbPort;
	
	protected function __construct() {
		// PHP 8.1+ makes mysqli throw by default; keep the framework's own
		// error handling (false return values + errorInfo()).
		mysqli_report(MYSQLI_REPORT_OFF);

		// mysqli does not accept 'host:port': the port is a separate argument.
		$this->dbServer = DB_Server;
		$this->dbPort = (DB_Port) ? (int) DB_Port : null;

		$this->connectionId = @mysqli_connect($this->dbServer, DB_User, DB_Password, '', $this->dbPort);

		if ($this->connectionId && DB_name != '') {
			if (!@mysqli_select_db($this->connectionId, DB_name)) {
				throw new Exception($this->errorInfo());
			}
		} else {
			throw new Exception($this->errorInfo());
		}
	}
	
	public static function getInstance($class=null) {
		return parent::getInstance(__CLASS__);
	}
			
	public function query($sql) { 
		if ($sql != '') {
			$this->query_result = @mysqli_query($this->connectionId, $sql);
			if ($this->query_result  === false) {
				throw new Exception($this->errorInfo($sql));
			}			
		} else {
			return false;
		}
		$this->affected_rows = mysqli_affected_rows($this->connectionId);
		$this->stringify_rows = false;
		return ($this->query_result) ? $this->query_result : false;
	}

	/**
	 * Runs $sql as a prepared statement, with $params bound to its ? placeholders in order.
	 * Integers and booleans are bound as integers, floats as doubles, NULL as NULL and
	 * everything else as strings. Without $params it is the same as query().
	 *
	 * @param array<int, mixed> $params
	 * @return mysqli_result|bool
	 */
	public function execute($sql, array $params = array()) {
		if (!$params) {
			return $this->query($sql);
		}

		$statement = @mysqli_prepare($this->connectionId, $sql);
		if ($statement === false) {
			throw new Exception($this->errorInfo($sql));
		}

		$types = '';
		$values = array();
		foreach (array_values($params) as $value) {
			if (is_int($value) || is_bool($value)) {
				$types .= 'i';
				$values[] = (int) $value;
			} elseif (is_float($value)) {
				$types .= 'd';
				$values[] = $value;
			} elseif (is_null($value)) {
				$types .= 's';
				$values[] = null;
			} else {
				$types .= 's';
				$values[] = (string) $value;
			}
		}

		if (!mysqli_stmt_bind_param($statement, $types, ...$values) || !@mysqli_stmt_execute($statement)) {
			$error = mysqli_stmt_error($statement);
			$errno = mysqli_stmt_errno($statement);
			mysqli_stmt_close($statement);
			throw new Exception('<u>SQL ERROR</u> <br /><br />' . $error . '<br /><br /><u>SQL ERROR NUMBER</u> <br /><br />' . $errno . '<br /><br /><u>SQL</u><br /><br />' . $sql . '<br />');
		}

		$this->affected_rows = mysqli_stmt_affected_rows($statement);
		$result = mysqli_stmt_get_result($statement);
		mysqli_stmt_close($statement);

		// mysqli_stmt_get_result() returns false for statements without a result set (INSERT, UPDATE...).
		$this->query_result = ($result instanceof mysqli_result) ? $result : true;
		$this->stringify_rows = true;
		return $this->query_result;
	}

	/**
	 * Quotes a table or column name for MySQL. It does not check that the name exists.
	 */
	public function quoteIdentifier($name) {
		return '`' . str_replace('`', '``', (string) $name) . '`';
	}
	
	/**
	 * @deprecated Values are escaped and copied into the SQL. Use execute() with parameters.
	 */
	public function buildArray($query, $assoc_ary = false) {
		if (!is_array($assoc_ary)) {
			throw new Exception('Is not a valid array');
		}

		$fields = array();
		$values = array();
		if ($query == 'INSERT') {
			foreach ($assoc_ary as $key => $var) {
				$fields[] = "`{$key}`";

				if (is_null($var)) {
					$values[] = 'NULL';
				} elseif (is_string($var)) {
					$values[] = "'" . $this->sql_escape($var) . "'";
				} else {
					$values[] = (is_bool($var)) ? intval($var) : $var;
				}
			}

			$query = ' (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $values) . ')';
		} else if ($query == 'UPDATE' || $query == 'SELECT') {
			$values = array();
			foreach ($assoc_ary as $key => $var) {
				if (is_null($var)) {					
					array_push($values, "`{$key}` = NULL");
				} elseif (is_string($var) and !is_numeric($var)) {
					array_push($values, "`{$key}` = '".$this->sql_escape($var)."'");
				} else {
					array_push($values, (is_bool($var)) ? "`{$key}` = ".intval($var) : "`".$key."` = $var");
				}
			}
			$query = implode(($query == 'UPDATE') ? ', ' : ' AND ', $values);
		}

		return $query;
	}
	
	public function fetchRow() {
		$row = mysqli_fetch_assoc($this->query_result);
		if ($row && $this->stringify_rows) {
			foreach ($row as $field => $value) {
				if (is_int($value) || is_float($value)) {
					$row[$field] = (string) $value;
				}
			}
		}
		return $row;
		/* TODO: Add Exception handler */		
	}
	
	public function rowSeek($rowNum) {
		$re = @mysqli_data_seek($this->query_result, $rowNum);
		if (!$re) {
			throw new Exception($this->errorInfo());
		}
		return $re;
	}

	/**
	 * The id generated by the last INSERT, or 0 when the table has no AUTO_INCREMENT column.
	 */
	public function lastId() {
		if (!$this->connectionId) {
			throw new Exception($this->errorInfo());
		}
		return mysqli_insert_id($this->connectionId);
	}
	
	function nextId($table, $primary) {		
		$this->query("select max(".$primary.") as nextId from ".$table);
		$row = @mysqli_fetch_assoc($this->query_result);
		return $row["nextId"] + 1;
	} 
	
	public function numRows() {
		$re = @mysqli_num_rows($this->query_result);
		if ($re === false) {
			throw new Exception($this->errorInfo());
		}
		return $re;
	}
	
	/**
	 * Rows changed by the last INSERT, UPDATE or DELETE. 0 is a valid result, not an error.
	 */
	function affectedRows() {
		if (!$this->connectionId || $this->affected_rows < 0) {
			throw new Exception($this->errorInfo());
		}
		return $this->affected_rows;
	}
	
	public function sql_escape($msg) {
		return mysqli_real_escape_string($this->connectionId, $msg);
	}
	
	public function errorInfo($sql = '') {
		// Before a connection exists, mysqli_error() would throw a TypeError in PHP 8.
		if ($this->connectionId instanceof mysqli) {
			$error = mysqli_error($this->connectionId);
			$errno = mysqli_errno($this->connectionId);
		} else {
			$error = mysqli_connect_error();
			$errno = mysqli_connect_errno();
		}
		return '<u>SQL ERROR</u> <br /><br />' . $error . '<br /><br /><u>SQL ERROR NUMBER</u> <br /><br />' . $errno . (($sql != '') ? '<br /><br /><u>SQL</u><br /><br />' . $sql : '') . '<br />';
	}
	
	public function close() {
		if (!$this->connectionId) {
			return false;
		}

		@mysqli_close($this->connectionId);
	}
	
	public function __destruct() {
		$this->close();
	}

}
?>