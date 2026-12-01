<?php

declare(strict_types=1);

namespace OWC\Woz\Http;

/**
 * An outgoing request. url(), headers() and body() can contain personal data or secrets and must never be logged.
 */
final class Request
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private string $method,
        private string $url,
        private array $headers,
        private ?string $body = null,
        private string $apiName = 'API',
    ) {
    }

    public function method(): string
    {
        return $this->method;
    }

    /**
     * Full URL including query string. Never log this.
     */
    public function url(): string
    {
        return $this->url;
    }

    /**
     * Request body. Never log this.
     */
    public function body(): ?string
    {
        return $this->body;
    }

    /**
     * URL path without host and query string; safe for logs and messages.
     */
    public function endpoint(): string
    {
        $path = parse_url($this->url, PHP_URL_PATH);

        return is_string($path) && '' !== $path ? $path : '/';
    }

    public function apiName(): string
    {
        return $this->apiName;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * @return list<string>
     */
    public function headerLines(): array
    {
        $lines = [];

        foreach ($this->headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return $lines;
    }
}
