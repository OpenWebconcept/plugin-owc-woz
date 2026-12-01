<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Support;

use OWC\Woz\Http\ClientInterface;
use OWC\Woz\Http\Response;
use RuntimeException;
use Throwable;

/**
 * ClientInterface that records calls and returns queued JSON bodies (or throws queued exceptions).
 */
final class FakeClient implements ClientInterface
{
    /** @var list<array{method: string, path: string, query: array<string, mixed>, json: array<string, mixed>|null}> */
    public array $calls = [];

    /** @var list<array<mixed>|Throwable> */
    private array $queue = [];

    public function __construct(private string $apiName = 'WOZ')
    {
    }

    /**
     * @param array<mixed> $body
     */
    public function respond(array $body): self
    {
        $this->queue[] = $body;

        return $this;
    }

    public function respondWithFixture(string $fixture): self
    {
        $body = json_decode((string) file_get_contents(dirname(__DIR__) . '/Fixtures/' . $fixture), true);

        return $this->respond(is_array($body) ? $body : []);
    }

    public function fail(Throwable $exception): self
    {
        $this->queue[] = $exception;

        return $this;
    }

    public function get(string $pathOrUrl, array $query = []): Response
    {
        $this->calls[] = ['method' => 'GET', 'path' => $pathOrUrl, 'query' => $query, 'json' => null];

        return $this->next($pathOrUrl);
    }

    public function post(string $pathOrUrl, array $json): Response
    {
        $this->calls[] = ['method' => 'POST', 'path' => $pathOrUrl, 'query' => [], 'json' => $json];

        return $this->next($pathOrUrl);
    }

    public function apiName(): string
    {
        return $this->apiName;
    }

    private function next(string $path): Response
    {
        $next = array_shift($this->queue);

        if (null === $next) {
            throw new RuntimeException('FakeClient: no response queued.');
        }

        if ($next instanceof Throwable) {
            throw $next;
        }

        return new Response(200, ['Content-Type' => 'application/hal+json'], (string) json_encode($next), '/' . $path, $this->apiName);
    }
}
