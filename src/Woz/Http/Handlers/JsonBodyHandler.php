<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\InvalidResponseError;
use OWC\Woz\Http\Response;

/**
 * A successful response must have a JSON body; otherwise "empty" could not be told apart from "broken".
 */
final class JsonBodyHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if ($response->isSuccessful() && ! $response->isValidJson()) {
            throw InvalidResponseError::fromResponse($response);
        }

        return $response;
    }
}
