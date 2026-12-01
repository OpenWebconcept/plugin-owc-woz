<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Errors;

/**
 * The request timed out (cURL error 28).
 */
class TimeoutError extends ConnectionError
{
}
