<?php

namespace Flavor\Helper;

use Flavor\Support\Registry;

class Ajax {

	protected $registry;
	protected $path;

	public function __construct(Registry $registry) {
		$this->registry = $registry;
		$this->path = $registry["path"];
	}

	public function getPath($url="") {
		return $this->path.$url;
	}

}
