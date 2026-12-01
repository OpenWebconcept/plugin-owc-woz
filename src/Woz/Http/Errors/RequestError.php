<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Errors;

use OWC\Woz\Http\ProblemDetails;
use OWC\Woz\Http\Response;
use RuntimeException;
use Throwable;

/**
 * Base class of all request failures. The message contains the API name, endpoint path, status and problem
 * title only — never the problem detail, query string or a request/response body.
 *
 * @phpstan-consistent-constructor
 */
class RequestError extends RuntimeException
{
    public function __construct(
        string $message,
        private string $apiName = '',
        private string $endpoint = '',
        private int $statusCode = 0,
        private ?Response $response = null,
        private ?ProblemDetails $problem = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public static function fromResponse(Response $response): static
    {
        $problem = ProblemDetails::fromResponse($response);
        $title = $problem?->title() ?? '';

        $message = sprintf(
            '%s API request to %s failed with HTTP %d: %s',
            $response->apiName(),
            $response->endpoint(),
            $response->statusCode(),
            '' !== $title ? $title : 'unexpected response'
        );

        return new static($message, $response->apiName(), $response->endpoint(), $response->statusCode(), $response, $problem);
    }

    public function getApiName(): string
    {
        return $this->apiName;
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }

    public function getProblemTitle(): string
    {
        return $this->problem?->title() ?? '';
    }

    public function getProblemCode(): string
    {
        return $this->problem?->code() ?? '';
    }

    /**
     * May contain personal data. Never log this.
     */
    public function getProblemDetail(): string
    {
        return $this->problem?->detail() ?? '';
    }

    /**
     * @return list<array{name: string, code: string}>
     */
    public function getInvalidParams(): array
    {
        return $this->problem?->invalidParams() ?? [];
    }
}
