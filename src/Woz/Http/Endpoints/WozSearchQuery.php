<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Endpoints;

use InvalidArgumentException;

/**
 * A validated search for GET /wozobjecten: by KvK number, BAG nummeraanduiding or address.
 * Exception messages never contain the rejected value.
 */
final class WozSearchQuery
{
    public const ROUTE_KVK = 'kvk';
    public const ROUTE_NUMMERAANDUIDING = 'nummeraanduiding';
    public const ROUTE_ADDRESS = 'address';

    /**
     * @param array<string, string|int> $parameters
     */
    private function __construct(private string $route, private array $parameters)
    {
    }

    public static function forKvk(string $kvk): self
    {
        if (1 !== preg_match('/^\d{8}$/', $kvk)) {
            throw new InvalidArgumentException('Invalid KvK number.');
        }

        return new self(self::ROUTE_KVK, ['kvkNummer' => $kvk]);
    }

    public static function forNummeraanduiding(string $nummeraanduidingIdentificatie): self
    {
        if (1 !== preg_match('/^\d{16}$/', $nummeraanduidingIdentificatie)) {
            throw new InvalidArgumentException('Invalid nummeraanduiding identification.');
        }

        return new self(self::ROUTE_NUMMERAANDUIDING, ['nummeraanduidingIdentificatie' => $nummeraanduidingIdentificatie]);
    }

    public static function forAddress(string $postcode, int $huisnummer, string $huisletter = '', string $toevoeging = ''): self
    {
        $postcode = strtoupper(str_replace(' ', '', trim($postcode)));
        $huisletter = trim($huisletter);
        $toevoeging = trim($toevoeging);

        if (1 !== preg_match('/^[1-9]\d{3}[A-Z]{2}$/', $postcode)) {
            throw new InvalidArgumentException('Invalid postcode.');
        }

        if ($huisnummer < 1 || $huisnummer > 99999) {
            throw new InvalidArgumentException('Invalid house number.');
        }

        if ('' !== $huisletter && 1 !== preg_match('/^[A-Za-z]$/', $huisletter)) {
            throw new InvalidArgumentException('Invalid house letter.');
        }

        if ('' !== $toevoeging && 1 !== preg_match('/^[A-Za-z0-9]{1,4}$/', $toevoeging)) {
            throw new InvalidArgumentException('Invalid house number addition.');
        }

        return new self(self::ROUTE_ADDRESS, array_filter([
            'postcode' => $postcode,
            'huisnummer' => $huisnummer,
            'huisletter' => $huisletter,
            'huisnummertoevoeging' => $toevoeging,
        ], static fn (string|int $value): bool => '' !== $value));
    }

    /**
     * Route name, safe for log context.
     */
    public function route(): string
    {
        return $this->route;
    }

    /**
     * @return array<string, string|int> Only non-empty parameters, with the exact API names.
     */
    public function toQuery(): array
    {
        return $this->parameters;
    }
}
