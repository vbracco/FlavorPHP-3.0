<?php

use Flavor\Http\Response;

// Controller used by RouterTest: each action answers in a different way.
class hello_controller extends appcontroller
{
    public function index($id = null)
    {
        echo 'index:' . $id;
    }

    public function show($id = null)
    {
        return Response::json(['id' => $id]);
    }

    public function greet($name = null, $lang = null)
    {
        return 'hola ' . $name . ' ' . $lang;
    }

    public function go($id = null)
    {
        echo 'never sent';
        $this->redirect('hello/index');
    }

    public function fail($id = null)
    {
        throw new \RuntimeException('database password is hunter2');
    }
}
