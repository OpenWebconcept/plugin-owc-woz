<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Http\Handlers;

use OWC\Woz\Http\Handlers\HandlerInterface;
use OWC\Woz\Http\Handlers\Stack;
use OWC\Woz\Http\Response;
use OWC\Woz\Tests\TestCase;

final class StackTest extends TestCase
{
    private const DEFAULT = ['unauthenticated', 'forbidden', 'notfound', 'badrequest', 'notacceptable', 'servererror', 'unexpected', 'jsonbody'];

    public function test_default_order(): void
    {
        $this->assertSame(self::DEFAULT, Stack::create()->names());
    }

    public function test_before_and_after(): void
    {
        $stack = Stack::create()
            ->before('notfound', 'x', $this->handler())
            ->after('notfound', 'y', $this->handler());

        $names = $stack->names();
        $position = array_search('notfound', $names, true);

        $this->assertSame('x', $names[$position - 1]);
        $this->assertSame('y', $names[$position + 1]);
        $this->assertCount(10, $names);
    }

    public function test_unknown_target_appends(): void
    {
        $names = Stack::create()->before('missing', 'x', $this->handler())->names();

        $this->assertSame('x', end($names));
    }

    public function test_pull_removes(): void
    {
        $this->assertNotContains('notfound', Stack::create()->pull('notfound')->names());
    }

    private function handler(): HandlerInterface
    {
        return new class() implements HandlerInterface {
            public function handle(Response $response): Response
            {
                return $response;
            }
        };
    }
}
