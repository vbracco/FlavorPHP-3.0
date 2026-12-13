<?php

namespace Flavor\Helper;

use Flavor\I18n\L10n;
use Flavor\Support\Registry;
use Flavor\Support\Singleton;

/**
  * Digg Style Pagination.
  *
  * The pagination algorithm is taken from Stranger Studios. Thanks!
  * http://www.strangerstudios.com/sandbox/pagination/diggstyle.php
  * 
  */

class Pagination extends Singleton {
	
	protected $registry;
	protected $path;
	protected $l10n;
	
    private $total_rows;
    private $limit;
    public $page;
    public $targetpage;
	
	public function __construct() {
		$this->registry = Registry::getInstance();
		$this->path = $this->registry["path"];
		$this->l10n = L10n::getInstance();
	}
	
	public static function getInstance($class=null) {
		return parent::getInstance(static::class);
	}
	
    function init($tr, $page, $limit, $targetpage) {
		$this->total_rows   = (int) $tr;
		$this->page         = (int) $page;
		$this->limit        = (int) $limit;
		$this->targetpage   = (string) $targetpage;

        return $this->getPagination();          
    }


	private function getPagination($adjacents = 1) {
		$target = e($this->targetpage);
		$prev = $this->page - 1;
		$next = $this->page + 1;
		$lastpage = ceil($this->total_rows / $this->limit);
		$lpm1 = $lastpage - 1;	   
		$pagination = "";		   
		if ($lastpage > 1) {   
			$pagination .= "<div class=\"pagination\">";
				   
			//previous button
			if ($this->page > 1) {
				$pagination .= "<a href=\"". $target. $prev ."\">".$this->l10n->__("Anterior")."</a>";
			} else {
				$pagination .= "<span class=\"disabled\">".$this->l10n->__("Anterior")."</span>";
			}
		   
			//pages   
			if ( $lastpage < 7 + ($adjacents * 2)) {
				for ($counter = 1; $counter <= $lastpage; $counter++) {
					if ($counter == $this->page) {
						$pagination .= '<span class="current">'.$counter.'</span>';
					} else {
				    	$pagination .= '<a href="'.$target . $counter . '">'.$counter.'</a>';
					}
				}
			} elseif ($lastpage >= 7 + ($adjacents * 2)) {
				if ($this->page < 1 + ($adjacents * 3)) {
					for ($counter = 1; $counter < 4 + ($adjacents * 2); $counter++) {
						if ($counter == $this->page) {
							$pagination .= '<span class="current">'.$counter.'</span>';
						} else {
							$pagination .= '<a href="'.$target . $counter.'">'.$counter.'</a>';
						}
					}
					$pagination .= "...";
					$pagination .= '<a href="'.$target . $lpm1 .'">'.$lpm1.'</a>';
					$pagination .= '<a href="'.$target. $lastpage.'">'.$lastpage.'</a>';       
				} elseif ($lastpage - ($adjacents * 2) > $this->page && $this->page > ($adjacents * 2)) {
					$pagination .= '<a href="'.$target.'1/">1</a>';
					$pagination .= '<a href="'.$target.'2/">2</a>';
					$pagination .= '...';
					for ($counter = $this->page - $adjacents; $counter <= $this->page + $adjacents; $counter++) {
						if ($counter == $this->page) {
							$pagination .= '<span class="current">'.$counter.'</span>';
						} else {
							$pagination .= '<a href="'.$target.$counter.'">'.$counter.'</a>';
						}
					}
					$pagination .= '...';
					$pagination .= '<a href="'.$target.$lpm1.'">'.$lpm1.'</a>';
					$pagination .= '<a href="'.$target.$lastpage.'">'.$lastpage.'</a>';
				} else {
					$pagination .= '<a href="'.$target.'1/">1</a>';
					$pagination .= '<a href="'.$target.'2/">2</a>';
					$pagination .= '...';
					for ($counter = $lastpage - (1 + ($adjacents * 3)); $counter <= $lastpage; $counter++) {
						if ($counter == $this->page) {
							$pagination .= '<span class="current">'.$counter.'</span>';
						} else {
							$pagination .= '<a href="'.$target.$counter.'">'.$counter.'</a>';
						}
					}
				}
			}
		   
			//next button
			if ( $this->page < $counter - 1 ) {
				$pagination .= "<a href=\"".$target . $next."\">".$this->l10n->__("Siguiente")."</a>";
			} else {
				$pagination .= "<span class=\"disabled\">".$this->l10n->__("Siguiente")."</span>";
			}
		   
			$pagination .= '</div>';
		}
		return $pagination;
	}
	
	
}
