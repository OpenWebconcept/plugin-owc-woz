<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\UnauthenticatedError;
use OWC\Woz\Http\Response;

/**
 * Throws on 401.
 */
final class UnauthenticatedHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (401 === $response->statusCode()) {
            throw UnauthenticatedError::fromResponse($response);
        }

        return $response;
    }
}
