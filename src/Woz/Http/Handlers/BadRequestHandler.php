<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\BadRequestError;
use OWC\Woz\Http\Response;

/**
 * Throws on 400.
 */
final class BadRequestHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (400 === $response->statusCode()) {
            throw BadRequestError::fromResponse($response);
        }

        return $response;
    }
}
