<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\ServerError;
use OWC\Woz\Http\Response;

/**
 * Throws on any 5xx.
 */
final class ServerErrorHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (500 <= $response->statusCode() && 600 > $response->statusCode()) {
            throw ServerError::fromResponse($response);
        }

        return $response;
    }
}
