<?php

declare(strict_types=1);

namespace OWC\Woz\Models;

/**
 * A cadastral parcel (perceel or appartementsrecht) from BRK, reduced to what is needed to find WOZ objects.
 * Rightholders, purchase prices and other BRK data are never mapped.
 */
final class KadastraalOnroerendeZaak
{
    public const TYPE_PERCEEL = 'perceel';
    public const TYPE_APPARTEMENTSRECHT = 'appartementsrecht';

    /**
     * @param list<string> $nummeraanduidingIdentificaties
     */
    public function __construct(
        public readonly string $identificatie,
        public readonly string $type,
        public readonly array $nummeraanduidingIdentificaties,
    ) {
    }

    /**
     * @param array<mixed> $data One element of _embedded.kadastraalOnroerendeZaken.
     */
    public static function fromArray(array $data): self
    {
        $identificatie = is_string($data['identificatie'] ?? null) ? trim($data['identificatie']) : '';
        $type = is_string($data['type'] ?? null) ? trim($data['type']) : '';
        $ids = [];

        foreach (is_array($data['adressen'] ?? null) ? $data['adressen'] : [] as $adres) {
            $id = is_array($adres) ? ($adres['nummeraanduidingIdentificatie'] ?? null) : null;

            if (is_string($id) && 1 === preg_match('/^\d{16}$/', $id) && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return new self($identificatie, $type, $ids);
    }

    public function isValid(): bool
    {
        return '' !== $this->identificatie;
    }

    public function hasAddress(): bool
    {
        return [] !== $this->nummeraanduidingIdentificaties;
    }
}
