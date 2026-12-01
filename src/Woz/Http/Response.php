<?php

declare(strict_types=1);

namespace OWC\Woz\Http;

final class Response
{
    /**
     * @var array<string, string> Lower-case header names.
     */
    private array $headers = [];

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private int $statusCode,
        array $headers,
        private string $body,
        private string $endpoint,
        private string $apiName = 'API',
    ) {
        foreach ($headers as $name => $value) {
            $this->headers[strtolower($name)] = $value;
        }
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function contentType(): string
    {
        return strtolower($this->header('content-type') ?? '');
    }

    /**
     * Raw response body. Never log this.
     */
    public function body(): string
    {
        return $this->body;
    }

    public function isSuccessful(): bool
    {
        return 200 <= $this->statusCode && 300 > $this->statusCode;
    }

    public function isValidJson(): bool
    {
        return is_array(json_decode($this->body, true));
    }

    /**
     * @return array<mixed> The decoded body, or [] when it is not a JSON object or array.
     */
    public function json(): array
    {
        $decoded = json_decode($this->body, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Path of the request; safe for logs.
     */
    public function endpoint(): string
    {
        return $this->endpoint;
    }

    public function apiName(): string
    {
        return $this->apiName;
    }
}
