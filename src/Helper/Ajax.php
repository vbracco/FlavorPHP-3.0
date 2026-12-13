<?php

namespace Flavor\Helper;

use Flavor\Support\Registry;

class Ajax {

	protected $registry;
	protected $path;

	public function __construct() {
		$this->registry = Registry::getInstance();
		$this->path = $this->registry["path"];
	}

	public function getPath($url="") {
		return $this->path.$url;
	}

}
