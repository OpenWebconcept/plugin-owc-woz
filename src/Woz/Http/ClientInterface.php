<?php

declare(strict_types=1);

namespace OWC\Woz\Http;

use OWC\Woz\Http\Errors\RequestError;

interface ClientInterface
{
    /**
     * @param string $pathOrUrl Relative ('wozobjecten'), origin-relative ('/iconnect/...') or an absolute https URL on the same origin.
     * @param array<string, scalar|null> $query Merged with a query in $pathOrUrl; null values are left out.
     *
     * @throws RequestError Always a subclass; never returns an unsuccessful response.
     */
    public function get(string $pathOrUrl, array $query = []): Response;

    /**
     * @param array<string, mixed> $json Request body, JSON encoded. Never logged.
     *
     * @throws RequestError
     */
    public function post(string $pathOrUrl, array $json): Response;

    public function apiName(): string;
}
