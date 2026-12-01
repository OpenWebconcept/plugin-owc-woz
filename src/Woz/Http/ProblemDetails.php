<?php

declare(strict_types=1);

namespace OWC\Woz\Http;

/**
 * RFC 7807 problem details (application/problem+json) from an error response.
 */
final class ProblemDetails
{
    private const MAX_TITLE_LENGTH = 200;

    /**
     * @param array<mixed> $data
     */
    private function __construct(private array $data)
    {
    }

    public static function fromResponse(Response $response): ?self
    {
        if (! str_contains($response->contentType(), 'json')) {
            return null;
        }

        $data = $response->json();

        if (! isset($data['title']) && ! isset($data['status']) && ! isset($data['code'])) {
            return null;
        }

        return new self($data);
    }

    /**
     * Short, generic description of the problem; control characters removed, at most 200 characters.
     */
    public function title(): string
    {
        $title = is_string($this->data['title'] ?? null) ? $this->data['title'] : '';
        $title = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $title));

        return mb_substr($title, 0, self::MAX_TITLE_LENGTH);
    }

    /**
     * Detailed description; may contain personal data. Never log this.
     */
    public function detail(): string
    {
        return is_string($this->data['detail'] ?? null) ? $this->data['detail'] : '';
    }

    public function code(): string
    {
        $code = $this->data['code'] ?? '';

        return is_string($code) || is_int($code) ? (string) $code : '';
    }

    public function status(): ?int
    {
        $status = $this->data['status'] ?? null;

        return is_int($status) ? $status : null;
    }

    /**
     * Invalid parameters with name and code only; the reason may echo input values and is dropped.
     *
     * @return list<array{name: string, code: string}>
     */
    public function invalidParams(): array
    {
        $params = $this->data['invalidParams'] ?? [];

        if (! is_array($params)) {
            return [];
        }

        $result = [];

        foreach ($params as $param) {
            if (! is_array($param)) {
                continue;
            }

            $result[] = [
                'name' => is_string($param['name'] ?? null) ? $param['name'] : '',
                'code' => is_string($param['code'] ?? null) ? $param['code'] : '',
            ];
        }

        return $result;
    }
}
