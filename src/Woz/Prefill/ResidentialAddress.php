<?php

declare(strict_types=1);

namespace OWC\Woz\Prefill;

/**
 * Residential address of the logged-in citizen according to the BRP (via Prefill Gravity Forms).
 */
final class ResidentialAddress
{
    public function __construct(
        public readonly string $nummeraanduidingIdentificatie,
        public readonly string $postcode,
        public readonly ?int $huisnummer,
        public readonly string $huisletter = '',
        public readonly string $huisnummertoevoeging = '',
    ) {
    }

    public function hasNummeraanduiding(): bool
    {
        return 1 === preg_match('/^\d{16}$/', $this->nummeraanduidingIdentificatie);
    }

    public function hasPostcodeHuisnummer(): bool
    {
        return '' !== $this->postcode && null !== $this->huisnummer;
    }
}
