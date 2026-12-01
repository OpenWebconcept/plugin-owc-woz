<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\ForbiddenError;
use OWC\Woz\Http\Response;

/**
 * Throws on 403.
 */
final class ForbiddenHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (403 === $response->statusCode()) {
            throw ForbiddenError::fromResponse($response);
        }

        return $response;
    }
}
