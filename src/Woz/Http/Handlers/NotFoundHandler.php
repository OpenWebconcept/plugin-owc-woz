<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\ResourceNotFoundError;
use OWC\Woz\Http\Response;

/**
 * Throws on 404.
 */
final class NotFoundHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (404 === $response->statusCode()) {
            throw ResourceNotFoundError::fromResponse($response);
        }

        return $response;
    }
}
