<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Transport;

use OWC\Woz\Http\Errors\ConnectionError;
use OWC\Woz\Http\Request;
use OWC\Woz\Http\Response;

interface TransportInterface
{
    /**
     * @param array<int, mixed> $curlOptions
     *
     * @throws ConnectionError When no HTTP response was received.
     */
    public function send(Request $request, array $curlOptions): Response;
}
