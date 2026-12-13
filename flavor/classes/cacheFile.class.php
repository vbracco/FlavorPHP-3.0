<?php 
/* 	===========================
	FlavorPHP 3.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 3.0 is a free software licensed under the MIT license	
	============================ */
?>
<?php
/**
 * CacheFile Class
 *
 * Stores each entry in its own file under Cache::root(), named by the SHA-256 of its key.
 * Entries are written to a temporary file and renamed, so readers never see half a file.
 *
 * Values are serialized, and read back without creating objects (allowed_classes false):
 * cache arrays and scalars. An object comes back as __PHP_Incomplete_Class.
 *
 * @package Cache
 **/
class cacheFile implements ArrayAccess {

	/**
	 * Retorna el elemento bajo la $key elegida, o false si no existe o caduco.
	 *
	 * @param string $key
	 * @param integer|null $expiration segundos; sino se usa el valor por defecto definido en {@link Cache}
	 * @return mixed
	 **/
	public function get($key, $expiration = null){
		if (! $expiration) {
			$expiration = Cache::CACHE_TIME;
		}
		$file = $this->getCacheFile($key);
		clearstatcache(true, $file);
		if (!is_file($file) || !is_readable($file)) {
			return false;
		}
		$mtime = filemtime($file);
		if ($mtime === false || (time() - $mtime) >= $expiration) {
			return false;
		}
		$data = @file_get_contents($file);
		if ($data === false) {
			return false;
		}
		return unserialize($data, array('allowed_classes' => false));
	}

	/**
	 * Asigna el objeto a una posicion unica del cache
	 *
	 * @return void
	 **/
	public function set($key, $value){
		$cacheDir = $this->getCacheDir($key);
		if (! is_dir($cacheDir) && ! @mkdir($cacheDir, 0700, true) && ! is_dir($cacheDir)) {
			throw new Exception('The cache directory could not be created');
		}

		$file = $this->getCacheFile($key);
		$temporary = $file.'.'.bin2hex(random_bytes(8)).'.tmp';
		if (@file_put_contents($temporary, serialize($value), LOCK_EX) === false) {
			@unlink($temporary);
			throw new Exception('Could not store data in cache file');
		}
		@chmod($temporary, 0600);
		if (! @rename($temporary, $file)) {
			@unlink($temporary);
			throw new Exception('Could not store data in cache file');
		}
	}

	/**
	 * Elimina una entrada en el cache
	 *
	 * @return void
	 * @throws Exception Cuando no se puede eliminar el archivo del cache correspondiente
	 **/
	public function delete($key){
		$file = $this->getCacheFile($key);
		if (is_file($file) && ! @unlink($file)) {
			throw new Exception("Cache file could not be deleted");
		}
	}

	private function hash($key){
		return hash('sha256', (string) $key);
	}

	private function getCacheDir($key){
		return Cache::root().DIRECTORY_SEPARATOR.substr($this->hash($key), 0, 2);
	}

	private function getCacheFile($key){
		return $this->getCacheDir($key).DIRECTORY_SEPARATOR.$this->hash($key);
	}

	public function __set($key, $value){
		$this->set($key, $value);
	}

	public function __get($key){
		return $this->get($key);
	}

	public function offsetExists(mixed $offset): bool {
		return $this->get($offset) !== false;
	}

	public function offsetSet(mixed $offset, mixed $value): void {
		$this->set($offset, $value);
	}

	public function offsetGet(mixed $offset): mixed {
		return $this->get($offset);
	}

	public function offsetUnset(mixed $offset): void {
		$this->delete($offset);
	}
}
