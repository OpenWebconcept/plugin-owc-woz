<?php

declare(strict_types=1);

namespace OWC\Woz\Tests;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use OWC\Woz\Foundation\Plugin;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use ReflectionMethod;
use WP_Mock;

abstract class TestCase extends PHPUnitTestCase
{
    use MockeryPHPUnitIntegration;

    protected function setUp(): void
    {
        parent::setUp();
        WP_Mock::setUp();
        Plugin::resetInstance();
    }

    protected function tearDown(): void
    {
        Plugin::resetInstance();
        WP_Mock::tearDown();
        parent::tearDown();
    }

    /**
     * Decoded JSON fixture from tests/Fixtures.
     *
     * @return array<mixed>
     */
    protected function fixture(string $name): array
    {
        $contents = file_get_contents(__DIR__ . '/Fixtures/' . $name);
        $data = json_decode((string) $contents, true);

        if (! is_array($data)) {
            self::fail(sprintf('Fixture %s is not valid JSON.', $name));
        }

        return $data;
    }

    /**
     * Call a non-public method.
     *
     * @param array<int, mixed> $parameters
     */
    protected function invokeMethod(object $object, string $method, array $parameters = []): mixed
    {
        $reflection = new ReflectionMethod($object, $method);

        return $reflection->invokeArgs($object, $parameters);
    }
}
