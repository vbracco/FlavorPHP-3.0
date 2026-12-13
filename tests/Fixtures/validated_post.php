<?php

// The `posts` table with a required title.
class validatedPost extends \Flavor\Database\Model
{
    protected $table = 'posts';

    public function __construct()
    {
        parent::__construct();
        $this->validate = [
            'title' => ['required' => true, 'rules' => [['rule' => VALID_NOT_EMPTY, 'message' => 'Required']]],
        ];
    }
}
