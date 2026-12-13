<?php

namespace Flavor\Database;

use Exception;
use PDO;
use PDOException;
use PDOStatement;

/**
 * MySQL and MariaDB through PDO (pdo_mysql). It behaves like MysqliDriver: rows are
 * arrays of strings (or null), errors are exceptions with the SQL error, and execute()
 * binds values to ? placeholders with real prepared statements.
 *
 * Use it with define('DB_Engine', 'pdo'); in config.php.
 */
class PdoDriver implements DriverInterface {

	use LegacySqlBuilder;

	/** @var PDO|null */
	protected $pdo;
	/** @var array<int, array<string, string|null>> */
	protected $rows = array();
	/** @var int */
	protected $position = 0;
	/** @var int */
	protected $affected_rows = 0;
	/** @var array<int, mixed>|null */
	protected $lastError = null;

	/**
	 * @param array<int, mixed> $options extra PDO attributes
	 */
	public function __construct(?string $dsn = null, ?string $user = null, ?string $password = null, array $options = array()) {
		if ($dsn === null) {
			$dsn = 'mysql:host='.DB_Server.(DB_Port ? ';port='.(int) DB_Port : '').';dbname='.DB_name.';charset='.Database::charset();
		}
		try {
			$this->pdo = new PDO($dsn, $user ?? DB_User, $password ?? DB_Password, $options + array(
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				PDO::ATTR_EMULATE_PREPARES => false,
				PDO::ATTR_STRINGIFY_FETCHES => true,
			));
		} catch (PDOException $e) {
			// The DSN and the password stay out of the message.
			throw new Exception('SQL error '.$e->getCode().': could not connect to the database', 0, $e);
		}
	}

	public function query($sql) {
		if ($sql == '') {
			return false;
		}
		return $this->run($sql, function () use ($sql) {
			$statement = $this->pdo()->query($sql);
			return $statement === false ? null : $statement;
		});
	}

	/**
	 * @param array<int, mixed> $params
	 */
	public function execute($sql, array $params = array()) {
		if (!$params) {
			return $this->query($sql);
		}
		return $this->run($sql, function () use ($sql, $params) {
			$statement = $this->pdo()->prepare($sql);
			$position = 1;
			foreach (array_values($params) as $value) {
				if (is_int($value) || is_bool($value)) {
					$statement->bindValue($position++, (int) $value, PDO::PARAM_INT);
				} elseif (is_null($value)) {
					$statement->bindValue($position++, null, PDO::PARAM_NULL);
				} else {
					$statement->bindValue($position++, is_float($value) ? (string) $value : (string) $value, PDO::PARAM_STR);
				}
			}
			$statement->execute();
			return $statement;
		});
	}

	public function quoteIdentifier($name) {
		return '`'.str_replace('`', '``', (string) $name).'`';
	}

	public function fetchRow() {
		if (!isset($this->rows[$this->position])) {
			return null;
		}
		return $this->rows[$this->position++];
	}

	public function rowSeek($rowNum) {
		if ($rowNum < 0 || ($rowNum > 0 && $rowNum >= count($this->rows))) {
			throw new Exception('Row '.(int) $rowNum.' does not exist');
		}
		$this->position = (int) $rowNum;
		return true;
	}

	public function lastId() {
		return (int) $this->pdo()->lastInsertId();
	}

	public function nextId($table, $primary) {
		$this->query('select max('.$primary.') as nextId from '.$table);
		$row = $this->fetchRow();
		return (int) ($row['nextId'] ?? 0) + 1;
	}

	public function numRows() {
		return count($this->rows);
	}

	public function affectedRows() {
		return $this->affected_rows;
	}

	/**
	 * @deprecated Use execute() with parameters.
	 */
	public function sql_escape($msg) {
		return substr((string) $this->pdo()->quote((string) $msg), 1, -1);
	}

	public function errorInfo($sql = '') {
		$error = $this->lastError ?? ($this->pdo ? $this->pdo->errorInfo() : array('', 0, 'no connection'));
		return 'SQL error '.($error[1] ?? 0).': '.($error[2] ?? '').(($sql != '') ? "\nSQL: ".$sql : '');
	}

	public function close() {
		$this->pdo = null;
		return true;
	}

	private function pdo() {
		if ($this->pdo === null) {
			throw new Exception('The database connection is closed');
		}
		return $this->pdo;
	}

	/**
	 * Runs a statement and keeps its rows, so fetchRow(), numRows() and rowSeek() work
	 * as with mysqli's buffered results.
	 *
	 * @param callable(): (PDOStatement|null) $statement
	 * @return bool
	 */
	private function run($sql, callable $statement) {
		$this->lastError = null;
		try {
			$result = $statement();
		} catch (PDOException $e) {
			$this->lastError = $e->errorInfo ?? array($e->getCode(), (int) $e->getCode(), $e->getMessage());
			throw new Exception($this->errorInfo($sql), 0, $e);
		}
		$this->rows = array();
		$this->position = 0;
		$this->affected_rows = 0;
		if ($result instanceof PDOStatement) {
			$this->affected_rows = $result->rowCount();
			if ($result->columnCount() > 0) {
				$this->rows = $result->fetchAll(PDO::FETCH_ASSOC);
				$this->affected_rows = count($this->rows);
			}
			$result->closeCursor();
		}
		return true;
	}
}
