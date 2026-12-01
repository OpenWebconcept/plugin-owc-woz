<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

use OWC\Woz\Http\Errors\ClientError;
use OWC\Woz\Http\Errors\RequestError;
use OWC\Woz\Http\Response;

/**
 * Throws on any non-2xx status not handled earlier: ClientError for 4xx, RequestError otherwise (e.g. redirects).
 */
final class UnexpectedStatusHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if ($response->isSuccessful()) {
            return $response;
        }

        if (400 <= $response->statusCode() && 500 > $response->statusCode()) {
            throw ClientError::fromResponse($response);
        }

        throw RequestError::fromResponse($response);
    }
}
