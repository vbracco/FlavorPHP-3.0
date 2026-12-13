<?php

// Same `posts` table, but forms may only assign the title.
class guardedPost extends \Flavor\Database\Model
{
    protected $table = 'posts';
    protected $fillable = ['title'];

    public function __construct()
    {
        parent::__construct();
    }
}
