<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\NotAcceptableError;
use OWC\Woz\Http\Response;

/**
 * Throws on 406.
 */
final class NotAcceptableHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (406 === $response->statusCode()) {
            throw NotAcceptableError::fromResponse($response);
        }

        return $response;
    }
}
