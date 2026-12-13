<?php

namespace Flavor\Database;

use ArrayAccess;
use Exception;
use Flavor\Container\Container;
use Flavor\Support\Inflector;
use Flavor\Support\Registry;
use InvalidArgumentException;

/**
 * Active Record.
 *
 * Every value goes to the database as a bound parameter of a prepared statement, and every
 * table or column name is checked against the table's columns before it reaches the SQL.
 *
 * Only the arguments documented as raw SQL ($extra in findAll(), the SQL of findBySql()
 * and findAllBySql()) are copied into the query: never build them from user input, pass
 * the values as $params with ? placeholders instead.
 */
class ActiveRecord implements ArrayAccess {
	private $record = array(); // Contiene los campos de la tabla
	private $auxRecord = array(); //contiene propiedades agregadas fuera de los campos de la tabla.
	private $dirty = array(); // columnas asignadas desde la ultima carga o guardado
	public $validateErrors;
	public $filterErrors;
	protected $keyField = "";
	protected $table = NULL;
	/**
	 * Columns that prepareFromArray() may assign. NULL means every column except the primary key.
	 * @var array<int, string>|null
	 */
	protected $fillable = NULL;
	private $isNew = true;
	private $multipleRecords = false;
	private $isValid = true;
	protected $registry;
	public $db;
	private $columns;

	/** @var array<string, array{columns: array<string, array<string, mixed>>, key: string}> */
	private static $schemaCache = array();

	/**
	 * Models are usually created with "new post()": then the registry (and its database
	 * connection) come from the default container.
	 */
	public function __construct(?Registry $registry = null) {
		$this->registry = $registry ?? Container::getDefault()->get(Registry::class);
		$this->validateErrors = $this->registry->validateErrors;
		$this->filterErrors = $this->registry->filterErrors;

		$this->db = $this->registry["db"];

		// A model can name its table in $table; otherwise it is the plural of the class name.
		if (empty($this->table)) {
			$this->table = $this->modelName();
		}

		if (!isset(self::$schemaCache[$this->table])) {
			self::$schemaCache[$this->table] = $this->readSchema();
		}
		$this->columns = self::$schemaCache[$this->table]['columns'];
		$this->keyField = self::$schemaCache[$this->table]['key'];

		foreach ($this->columns as $field => $column) {
			$this->record[$field] = NULL;
		}
	}

	/**
	 * @return array{columns: array<string, array<string, mixed>>, key: string}
	 */
	private function readSchema() {
		$columns = array();
		$key = "";
		$this->db->query("SHOW COLUMNS FROM ".$this->db->quoteIdentifier($this->table));
		while ($row = $this->db->fetchRow()) {
			$columns[$row["Field"]] = $row;
			if ($row["Key"] === "PRI" && $key === "") {
				$key = $row["Field"];
			}
		}

		if ($key === "") {
			throw new Exception("Primary Column not found for Table: '".$this->table."'");
		}

		return array('columns' => $columns, 'key' => $key);
	}

	/**
	 * Forgets the cached table structure, for instance after a migration.
	 */
	public static function clearSchemaCache() {
		self::$schemaCache = array();
	}

	public function __set($key, $value){
		if(array_key_exists($key,$this->record)){
			$this->record[$key]=$value;
			$this->dirty[$key] = true;
		}else{
			$this->auxRecord[$key] = $value;
		}
	}

	public function __get($key){
		if(array_key_exists($key,$this->record)){
			return $this->record[$key];
		}elseif(array_key_exists($key,$this->auxRecord)){
			return $this->auxRecord[$key];
		}
		return NULL;
	}

	public function __isset($key){
		return isset($this->record[$key]) || isset($this->auxRecord[$key]);
	}

	public function __call($method, $args){
		if (strncmp($method, "findBy", 6) === 0 && strlen($method) > 6) {
			return $this->findBy(substr($method, 6), $args[0] ?? NULL);
		}
		throw new Exception("Method (".$method.") not declarated in the Active Record.");
	}

	private function modelName(){
		$source = static::class;
		if(preg_match("/([a-z])([A-Z])/", $source, $reg)){
			$source = str_replace($reg[0], $reg[1]."_".strtolower($reg[2]), $source);
		}
		return strtolower(Inflector::pluralize($source));
	}

	/**
	 * Assigns the values of an array (usually the posted form) to the record.
	 *
	 * Only table columns are assigned, never the primary key, and only those listed in
	 * $fillable when the model defines it. Other keys become extra properties, as with
	 * $model->name = value, except names of the model's own properties, which are ignored.
	 */
	public function prepareFromArray($array){
		foreach ($array as $key => $var) {
			$key = (string) $key;
			if (array_key_exists($key, $this->record)) {
				if ($key === $this->keyField) {
					continue;
				}
				if (is_array($this->fillable) && !in_array($key, $this->fillable, true)) {
					continue;
				}
				$this->record[$key] = $var;
				$this->dirty[$key] = true;
			} elseif (!property_exists($this, $key)) {
				$this->auxRecord[$key] = $var;
			}
		}
	}

	/**
	 * Inserts a row with the given column => value pairs and returns its id.
	 */
	public function create($values) {
		$fields = array();
		$params = array();
		foreach ($values as $field => $value) {
			$fields[] = $this->column($field);
			$params[] = $this->toDatabase($field, $value);
		}

		if ($fields) {
			$sql = "INSERT INTO ".$this->tableName()." (".implode(", ", $fields).") VALUES (".$this->placeholders(count($params)).")";
		} else {
			$sql = "INSERT INTO ".$this->tableName()." () VALUES ()";
		}

		$rs = $this->db->execute($sql, $params);
		if (!$rs) {
			throw new Exception("SQL Error, Insert Failed");
		}

		return $this->db->lastId();
	}

	public function invalidate(){
		$this->isValid = false;
	}

	/**
	 * Cleans the values before save(). Flavor\Database\Model applies its $filter rules.
	 *
	 * @param array<string, mixed> $datos
	 * @return array<string, mixed>
	 */
	public function doFilter($datos) {
		return $datos;
	}

	/**
	 * Whether the values may be saved. Flavor\Database\Model checks its $validate rules.
	 *
	 * @param array<string, mixed> $datos
	 */
	public function validates($datos) {
		return true;
	}

	public function save() {
		$this->record =	$this->doFilter($this->record);
		$this->isValid = $this->validates($this->record);

		if ($this->isValid) {
			if( $this->isNew ) {
				$now = date("Y-m-d H:i:s");
				if(isset($this->columns["created"])){
					$this->record["created"] = $now;
					$this->dirty["created"] = true;
				}
				if(isset($this->columns["modified"])){
					$this->record["modified"] = $now;
					$this->dirty["modified"] = true;
				}

				// Only the columns that were assigned: the others keep their database default,
				// and an empty primary key lets AUTO_INCREMENT choose the id.
				$values = array();
				foreach ($this->dirty as $field => $flag) {
					if ($field === $this->keyField && ($this->record[$field] === NULL || $this->record[$field] === "")) {
						continue;
					}
					$values[$field] = $this->record[$field];
				}

				$id = $this->create($values);
				if ($id || !isset($values[$this->keyField])) {
					$this->record[$this->keyField] = $id;
				}
				$this->isNew = false;
				$this->dirty = array();
				return $this->record[$this->keyField];
			} else {
				return $this->update();
			}
		} else {
			return NULL;
		}
	}

	public function update() {
		if( !isset( $this->record[$this->keyField] ) || $this->record[$this->keyField] === "" ) {
			throw new Exception( "Primary Key Missing, update failed" );
		}

		if(isset($this->columns["modified"]) && $this->dirty){
			$this->record["modified"] = date("Y-m-d H:i:s");
			$this->dirty["modified"] = true;
		}

		$sets = array();
		$params = array();
		foreach ($this->dirty as $field => $flag) {
			if ($field === $this->keyField) {
				continue;
			}
			$sets[] = $this->column($field)." = ?";
			$params[] = $this->toDatabase($field, $this->record[$field]);
		}

		if (!$sets) {
			return true;
		}

		$params[] = $this->record[$this->keyField];
		$sql = "UPDATE ".$this->tableName()." SET ".implode(", ", $sets)." WHERE ".$this->column($this->keyField)." = ?";
		$rs = $this->db->execute($sql, $params);
		if (!$rs) {
			throw new Exception("SQL Error, Update Failed");
		}

		$this->dirty = array();
		return $rs;
	}

	public function delete(){
		if($this->isNew) return 0;
		if(count($this->record) == 0) return 0;

		if($this->multipleRecords){
			$keys = array();
			foreach($this->record as $row){
				$keys[] = $row[$this->keyField];
			}
			$sql = "DELETE FROM ".$this->tableName()." WHERE ".$this->column($this->keyField)." IN (".$this->placeholders(count($keys)).")";
			$rs = $this->db->execute($sql, $keys);
		}else{
			$sql = "DELETE FROM ".$this->tableName()." WHERE ".$this->column($this->keyField)." = ?";
			$rs = $this->db->execute($sql, array($this->record[$this->keyField]));
		}

		if (!$rs) {
			throw new Exception("SQL Error, Remove Failed");
		}

		return true;
	}

	public function isNew(){
		return $this->isNew;
	}

	public function find($id) {
		$sql = "SELECT * FROM ".$this->tableName()." WHERE ".$this->column($this->keyField)." = ? LIMIT 1";
		return $this->findBySql($sql, array($id));
	}

	/**
	 * @param string|array<int, string> $field a column, or several to match all of them
	 * @param mixed $value the value, or one value per column
	 */
	public function findBy($field, $value) {
		list($where, $params) = $this->whereEquals($field, $value);
		$sql = "SELECT * FROM ".$this->tableName()." WHERE ".$where." LIMIT 1";
		return $this->findBySql($sql, $params);
	}

	/**
	 * Runs a SELECT and loads its first row. $sql is raw SQL: put values in $params with ? placeholders.
	 */
	public function findBySql($sql, $params = array()) {
		$this->db->execute($sql, $params);
		if($this->db->numRows() != 0){
			$this->record = $this->db->fetchRow();
			$this->isNew = false;
			$this->multipleRecords = false;
			$this->dirty = array();
		}
		return $this->record;
	}

	/**
	 * @param string|null $fields '*' or a comma separated list of columns
	 * @param string|null $order  columns, each optionally followed by ASC or DESC
	 * @param int|string|null $limit a row count, or "offset, count"
	 * @param string|null $extra  raw SQL added after FROM (WHERE, JOIN...): use ? placeholders and $params for values
	 * @param array<int, mixed> $params values for the placeholders in $extra
	 */
	public function findAll($fields=NULL, $order=NULL ,$limit=NULL, $extra=NULL, $params=array()) {
		$sql = "SELECT ".$this->selectList($fields)." FROM ".$this->tableName()." ";
		if($extra) $sql.= $extra." ";
		if($order) $sql.= "ORDER BY ".$this->orderBy($order)." ";
		if($limit) $sql.= "LIMIT ".$this->limit($limit);
		return $this->findAllBySql($sql, $params);
	}

	public function findAllBy($field, $value){
		list($where, $params) = $this->whereEquals($field, $value);
		$sql = "SELECT * FROM ".$this->tableName()." WHERE ".$where;
		if (!is_array($field)) {
			$sql .= " ORDER BY ".$this->column($this->keyField)." ASC";
		}
		return $this->findAllBySql($sql, $params);
	}

	/**
	 * Runs a SELECT and loads all its rows. $sql is raw SQL: put values in $params with ? placeholders.
	 */
	public function findAllBySql($sql, $params = array()) {
		$this->db->execute($sql, $params);
		$rows = array();
		if($this->db->numRows() != 0){
			while($row = $this->db->fetchRow()) $rows[] = $row;
			$this->isNew = false;
			$this->multipleRecords = true;
			$this->record = $rows;
			$this->dirty = array();
		}
		return $rows;
	}

	public function getPrimaryKey() {
		return $this->keyField;
	}

	public function offsetExists(mixed $offset): bool {
		return (isset( $this->record[$offset] ) || isset ($this->auxRecord[$offset]) );
	}

	public function offsetGet(mixed $offset): mixed {
		if(array_key_exists($offset,$this->record)){
			return $this->record[$offset];
		}elseif(array_key_exists($offset,$this->auxRecord)){
			return $this->auxRecord[$offset];
		}
		return null;
	}

	public function offsetSet(mixed $offset, mixed $value): void {
		if( $offset == $this->keyField ) {
			throw new Exception("Primary Key can't be set or changed");
		}
		if(array_key_exists($offset,$this->record)){
			$this->record[$offset] = $value;
			$this->dirty[$offset] = true;
		}else{
			$this->auxRecord[$offset] = $value;
		}
	}

	public function offsetUnset(mixed $offset): void {
		if( isset( $this->record[$offset] ) ) {
			unset( $this->record[$offset] );
			unset( $this->dirty[$offset] );
		}elseif( isset( $this->auxRecord[$offset]) ){
			unset( $this->auxRecord[$offset] );
		}
	}

	public function sql_escape($msg){
		return $this->db->sql_escape($msg);
	}

	/**
	 * Returns the quoted name of a column of this table, or throws if it is not one.
	 * Column names are matched without regard to case, as MySQL does.
	 */
	protected function column($name) {
		$name = trim((string) $name);
		if (!isset($this->columns[$name])) {
			$found = NULL;
			foreach ($this->columns as $field => $column) {
				if (strcasecmp($field, $name) === 0) {
					$found = $field;
					break;
				}
			}
			if ($found === NULL) {
				throw new InvalidArgumentException("Unknown column '".$name."' in table '".$this->table."'");
			}
			$name = $found;
		}
		return $this->db->quoteIdentifier($name);
	}

	private function tableName() {
		return $this->db->quoteIdentifier($this->table);
	}

	private function placeholders($count) {
		return implode(", ", array_fill(0, $count, "?"));
	}

	/**
	 * @return array{0: string, 1: array<int, mixed>}
	 */
	private function whereEquals($field, $value) {
		$fields = is_array($field) ? array_values($field) : array($field);
		$values = is_array($field) ? array_values((array) $value) : array($value);
		$conditions = array();
		foreach ($fields as $i => $name) {
			$conditions[] = $this->column($name)." = ?";
		}
		$params = array();
		foreach ($fields as $i => $name) {
			$params[] = $values[$i] ?? NULL;
		}
		return array("(".implode(" AND ", $conditions).")", $params);
	}

	private function selectList($fields) {
		$fields = trim((string) $fields);
		if ($fields === "" || $fields === "*") {
			return "*";
		}
		$list = array();
		foreach (explode(",", $fields) as $field) {
			$list[] = $this->column($field);
		}
		return implode(", ", $list);
	}

	private function orderBy($order) {
		$list = array();
		foreach (explode(",", (string) $order) as $part) {
			if (!preg_match('/^\s*([A-Za-z0-9_]+)(?:\s+(ASC|DESC))?\s*$/i', $part, $m)) {
				throw new InvalidArgumentException("Invalid ORDER BY: '".$order."'");
			}
			$list[] = $this->column($m[1]).(isset($m[2]) ? " ".strtoupper($m[2]) : "");
		}
		return implode(", ", $list);
	}

	private function limit($limit) {
		if (is_int($limit) && $limit >= 0) {
			return (string) $limit;
		}
		if (!preg_match('/^\s*(\d+)\s*(?:,\s*(\d+)\s*)?$/', (string) $limit, $m)) {
			throw new InvalidArgumentException("Invalid LIMIT: '".$limit."'");
		}
		return isset($m[2]) ? ((int) $m[1]).", ".((int) $m[2]) : (string) (int) $m[1];
	}

	/**
	 * An empty string sent to a nullable column that does not hold text (a number, a date...)
	 * is stored as NULL, as forms send '' for an empty field and strict SQL mode rejects it.
	 */
	private function toDatabase($field, $value) {
		if ($value === "" && isset($this->columns[$field])) {
			$column = $this->columns[$field];
			$isText = (bool) preg_match('/char|text|enum|set|blob|binary/i', (string) $column["Type"]);
			if (!$isText && $column["Null"] === "YES") {
				return NULL;
			}
		}
		if (is_bool($value)) {
			return (int) $value;
		}
		return $value;
	}
}
