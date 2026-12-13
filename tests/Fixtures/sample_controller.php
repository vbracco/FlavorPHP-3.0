<?php

// Controller used by RouterTest and ControllerCsrfTest.
class sample_controller extends appcontroller
{
    public function index($id = null)
    {
    }

    public function show($id = null)
    {
    }

    public static function helper()
    {
    }

    public function _hidden()
    {
    }

    protected function secret()
    {
    }

    public function csrfCheck(): bool
    {
        return $this->isValidCsrfRequest();
    }
}
