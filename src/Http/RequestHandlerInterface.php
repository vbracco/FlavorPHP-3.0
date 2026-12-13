<?php

namespace Flavor\Http;

/** The same method as PSR-15's RequestHandlerInterface, for Flavor's own Request and Response. */
interface RequestHandlerInterface {

	public function handle(Request $request): Response;
}
