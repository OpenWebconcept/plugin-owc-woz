<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Support;

use OWC\Woz\Http\Request;
use OWC\Woz\Http\Response;
use OWC\Woz\Http\Transport\TransportInterface;
use RuntimeException;
use Throwable;

/**
 * Records requests and returns queued responses (or throws queued exceptions) in order.
 */
final class FakeTransport implements TransportInterface
{
    /** @var list<Request> */
    public array $requests = [];

    /** @var list<array<int, mixed>> */
    public array $options = [];

    /** @var list<array{status: int, headers: array<string, string>, body: string}|Throwable> */
    private array $queue = [];

    /**
     * @param array<string, string> $headers
     */
    public function respond(int $status, string $body, array $headers = ['Content-Type' => 'application/hal+json']): self
    {
        $this->queue[] = ['status' => $status, 'headers' => $headers, 'body' => $body];

        return $this;
    }

    public function respondWithFixture(int $status, string $fixture, string $contentType = 'application/problem+json'): self
    {
        return $this->respond($status, (string) file_get_contents(dirname(__DIR__) . '/Fixtures/' . $fixture), ['Content-Type' => $contentType]);
    }

    public function fail(Throwable $exception): self
    {
        $this->queue[] = $exception;

        return $this;
    }

    public function send(Request $request, array $curlOptions): Response
    {
        $this->requests[] = $request;
        $this->options[] = $curlOptions;

        $next = array_shift($this->queue);

        if (null === $next) {
            throw new RuntimeException('FakeTransport: no response queued.');
        }

        if ($next instanceof Throwable) {
            throw $next;
        }

        return new Response($next['status'], $next['headers'], $next['body'], $request->endpoint(), $request->apiName());
    }

    public function lastRequest(): Request
    {
        $request = end($this->requests);

        if (false === $request) {
            throw new RuntimeException('FakeTransport: no request sent.');
        }

        return $request;
    }

    /**
     * @return array<int, mixed>
     */
    public function lastOptions(): array
    {
        $options = end($this->options);

        return false === $options ? [] : $options;
    }
}
