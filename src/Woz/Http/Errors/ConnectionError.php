<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Errors;

/**
 * No HTTP response (status 0): DNS, TLS or network failure.
 */
class ConnectionError extends RequestError
{
}
