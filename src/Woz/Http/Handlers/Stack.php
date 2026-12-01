<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Handlers;

/**
 * Ordered, named list of response handlers.
 */
final class Stack
{
    /**
     * @var array<string, HandlerInterface>
     */
    private array $handlers = [];

    public static function create(): self
    {
        return (new self())
            ->push('unauthenticated', new UnauthenticatedHandler())
            ->push('forbidden', new ForbiddenHandler())
            ->push('notfound', new NotFoundHandler())
            ->push('badrequest', new BadRequestHandler())
            ->push('notacceptable', new NotAcceptableHandler())
            ->push('servererror', new ServerErrorHandler())
            ->push('unexpected', new UnexpectedStatusHandler())
            ->push('jsonbody', new JsonBodyHandler());
    }

    /**
     * Add (or replace) a handler at the end.
     */
    public function push(string $name, HandlerInterface $handler): self
    {
        unset($this->handlers[$name]);
        $this->handlers[$name] = $handler;

        return $this;
    }

    public function pull(string $name): self
    {
        unset($this->handlers[$name]);

        return $this;
    }

    /**
     * Insert a handler directly before $find; appended when $find does not exist.
     */
    public function before(string $find, string $name, HandlerInterface $handler): self
    {
        return $this->insert($find, 0, $name, $handler);
    }

    /**
     * Insert a handler directly after $find; appended when $find does not exist.
     */
    public function after(string $find, string $name, HandlerInterface $handler): self
    {
        return $this->insert($find, 1, $name, $handler);
    }

    /**
     * @return array<string, HandlerInterface>
     */
    public function all(): array
    {
        return $this->handlers;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->handlers);
    }

    private function insert(string $find, int $offset, string $name, HandlerInterface $handler): self
    {
        unset($this->handlers[$name]);
        $position = array_search($find, array_keys($this->handlers), true);

        if (false === $position) {
            return $this->push($name, $handler);
        }

        $position += $offset;
        $this->handlers = array_slice($this->handlers, 0, $position, true)
            + [$name => $handler]
            + array_slice($this->handlers, $position, null, true);

        return $this;
    }
}
