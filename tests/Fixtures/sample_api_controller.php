<?php

// REST controller used by ControllerCsrfTest.
class sample_api_controller extends restful
{
    protected function get($data)
    {
    }

    protected function post($data)
    {
    }

    protected function put($data)
    {
    }

    protected function delete($data)
    {
    }

    public function csrfCheck(): bool
    {
        return $this->isValidCsrfRequest();
    }
}
