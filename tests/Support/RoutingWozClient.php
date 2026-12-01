<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Support;

use OWC\Woz\Http\ClientInterface;
use OWC\Woz\Http\Response;
use RuntimeException;
use Throwable;

/**
 * WOZ client fake that answers by query parameter (e.g. nummeraanduidingIdentificatie => body) and records calls.
 * Unknown queries return an empty collection.
 */
final class RoutingWozClient implements ClientInterface
{
    /** @var list<array<string, mixed>> */
    public array $calls = [];

    /** @var array<string, array<mixed>|Throwable> */
    private array $routes = [];

    /**
     * @param array<mixed>|Throwable $answer
     */
    public function on(string $parameter, string $value, array|Throwable $answer): self
    {
        $this->routes[$parameter . '=' . $value] = $answer;

        return $this;
    }

    public function onFixture(string $parameter, string $value, string $fixture): self
    {
        $body = json_decode((string) file_get_contents(dirname(__DIR__) . '/Fixtures/' . $fixture), true);

        return $this->on($parameter, $value, is_array($body) ? $body : []);
    }

    public function get(string $pathOrUrl, array $query = []): Response
    {
        $this->calls[] = $query;

        foreach ($query as $parameter => $value) {
            $answer = $this->routes[$parameter . '=' . $value] ?? null;

            if ($answer instanceof Throwable) {
                throw $answer;
            }

            if (is_array($answer)) {
                return new Response(200, [], (string) json_encode($answer), '/wozobjecten', 'WOZ');
            }
        }

        return new Response(200, [], '{"_embedded":{"wozObjecten":[]}}', '/wozobjecten', 'WOZ');
    }

    public function post(string $pathOrUrl, array $json): Response
    {
        throw new RuntimeException('Not supported.');
    }

    public function apiName(): string
    {
        return 'WOZ';
    }

    /**
     * Calls that contained the given parameter value.
     */
    public function callsWith(string $parameter, string $value): int
    {
        return count(array_filter($this->calls, static fn (array $query): bool => ($query[$parameter] ?? null) === $value));
    }
}
