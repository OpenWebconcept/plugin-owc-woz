<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Logging;

use DateTimeImmutable;
use Monolog\Level;
use Monolog\LogRecord;
use OWC\Woz\Logging\PiiRedactionProcessor;
use OWC\Woz\Tests\TestCase;

final class PiiRedactionProcessorTest extends TestCase
{
    public function test_redacts_keys_and_strips_url_query(): void
    {
        $record = $this->process('x', [
            'kvkNummer' => '69599084',
            'url' => 'https://h/v1/wozobjecten?kvkNummer=69599084',
            'status' => 400,
        ]);

        $this->assertSame([
            'kvkNummer' => '[redacted]',
            'url' => 'https://h/v1/wozobjecten',
            'status' => 400,
        ], $record->context);
    }

    public function test_redacts_numbers_and_postcodes_in_message(): void
    {
        $this->assertSame('BSN [redacted] failed', $this->process('BSN 999993653 failed')->message);
        $this->assertSame('KvK [redacted] at [redacted]', $this->process('KvK 69599084 at 1234 AB')->message);
    }

    public function test_keeps_oin_and_status_codes(): void
    {
        $message = 'OIN 00000001234567890000 returned HTTP 401';

        $this->assertSame($message, $this->process($message)->message);
    }

    public function test_nested_arrays_and_case_insensitive_keys(): void
    {
        $record = $this->process('x', [
            'request' => [
                'Postcode' => '1234AB',
                'BODY' => '{"a":1}',
                'note' => 'woont op 1234AB',
                'endpoint' => '/wozobjecten#fragment',
            ],
            'headers' => ['x-api-key' => 'secret'],
            'invalid_params' => [['name' => 'kvkNummer', 'code' => 'pattern']],
        ], ['passphrase' => 'geheim', 'file' => 'Client.php']);

        $this->assertSame([
            'request' => [
                'Postcode' => '[redacted]',
                'BODY' => '[redacted]',
                'note' => 'woont op [redacted]',
                'endpoint' => '/wozobjecten',
            ],
            'headers' => '[redacted]',
            'invalid_params' => [['name' => 'kvkNummer', 'code' => 'pattern']],
        ], $record->context);
        $this->assertSame(['passphrase' => '[redacted]', 'file' => 'Client.php'], $record->extra);
    }

    /**
     * @param array<mixed> $context
     * @param array<mixed> $extra
     */
    private function process(string $message, array $context = [], array $extra = []): LogRecord
    {
        $record = new LogRecord(new DateTimeImmutable(), 'owcwoz', Level::Error, $message, $context, $extra);

        return (new PiiRedactionProcessor())($record);
    }
}
