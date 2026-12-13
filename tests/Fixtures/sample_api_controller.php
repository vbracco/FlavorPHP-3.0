<?php

// REST controller used by ControllerCsrfTest.
class sample_api_controller extends \Flavor\Controller\RestController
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

    /** @param array<int, string> $origins */
    public function corsFor(string $origin, array $origins): array
    {
        $this->corsOrigins = $origins;
        return $this->corsHeaders($origin);
    }

    public function csrfCheck(): bool
    {
        return $this->isValidCsrfRequest();
    }
}
