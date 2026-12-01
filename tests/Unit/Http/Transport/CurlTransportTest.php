<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Http\Transport;

use OWC\Woz\Http\Errors\ConnectionError;
use OWC\Woz\Http\Errors\TimeoutError;
use OWC\Woz\Http\Request;
use OWC\Woz\Http\Transport\CurlTransport;
use OWC\Woz\Tests\TestCase;

final class CurlTransportTest extends TestCase
{
    private const URL = 'https://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1/wozobjecten?kvkNummer=69599084';

    public function test_timeout(): void
    {
        $error = CurlTransport::errorFor(28, 'Operation timed out', $this->request());

        $this->assertInstanceOf(TimeoutError::class, $error);
        $this->assertSame('/iconnect/apihcwoz/v1/wozobjecten', $error->getEndpoint());
        $this->assertSame('WOZ', $error->getApiName());
    }

    public function test_connection_error_never_contains_url(): void
    {
        $error = CurlTransport::errorFor(7, 'Failed to connect to ' . self::URL, $this->request());

        $this->assertSame(ConnectionError::class, $error::class);
        $this->assertStringContainsString('/iconnect/apihcwoz/v1/wozobjecten', $error->getMessage());
        $this->assertStringNotContainsString('69599084', $error->getMessage());
        $this->assertStringNotContainsString('lab.api.mijniconnect.nl', $error->getMessage());
    }

    private function request(): Request
    {
        return new Request('GET', self::URL, [], null, 'WOZ');
    }
}
