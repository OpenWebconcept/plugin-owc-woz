<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\RequestError;
use OWC\Woz\Http\Response;

interface HandlerInterface
{
    /**
     * @throws RequestError When the response represents a failure.
     */
    public function handle(Response $response): Response;
}
