<?php

declare(strict_types=1);

namespace OWC\Woz\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Removes personal data and secrets from every log record before it is written.
 */
final class PiiRedactionProcessor implements ProcessorInterface
{
    public const REDACTED = '[redacted]';

    private const REDACTED_KEYS = [
        'bsn',
        'burgerservicenummer',
        'kvk',
        'kvknummer',
        'kvk_nummer',
        'nummeraanduidingidentificatie',
        'kadastraleaanduiding',
        'kadastraleidentificaties',
        'postcode',
        'huisnummer',
        'huisletter',
        'huisnummertoevoeging',
        'adres',
        'address',
        'aanduiding',
        'identificatie',
        'body',
        'response',
        'headers',
        'query',
        'x-api-key',
        'api_key',
        'apikey',
        'passphrase',
    ];

    private const URL_KEYS = ['url', 'endpoint'];

    /**
     * 8 digits (KvK) or 9 digits (BSN) as a separate number, and Dutch postcodes.
     */
    private const PATTERNS = [
        '/\b\d{8,9}\b/',
        '/\b\d{4}\s?[A-Za-z]{2}\b/',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: self::redactString($record->message),
            context: $this->redactArray($record->context),
            extra: $this->redactArray($record->extra),
        );
    }

    public static function redactString(string $value): string
    {
        return (string) preg_replace(self::PATTERNS, self::REDACTED, $value);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function redactArray(array $data): array
    {
        foreach ($data as $key => $value) {
            $normalizedKey = is_string($key) ? strtolower($key) : '';

            if (in_array($normalizedKey, self::REDACTED_KEYS, true)) {
                $data[$key] = self::REDACTED;

                continue;
            }

            if (in_array($normalizedKey, self::URL_KEYS, true) && is_string($value)) {
                $value = self::stripQuery($value);
            }

            $data[$key] = $this->redactValue($value);
        }

        return $data;
    }

    private function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redactArray($value);
        }

        return is_string($value) ? self::redactString($value) : $value;
    }

    private static function stripQuery(string $url): string
    {
        return (string) preg_replace('/[?#].*$/s', '', $url);
    }
}
