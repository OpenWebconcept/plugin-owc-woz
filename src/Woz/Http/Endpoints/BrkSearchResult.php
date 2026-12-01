<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Endpoints;

use OWC\Woz\Models\KadastraalOnroerendeZaak;

final class BrkSearchResult
{
    /**
     * @param list<KadastraalOnroerendeZaak> $zaken
     * @param bool $truncated BRK indicated more results than returned.
     */
    public function __construct(private array $zaken, private bool $truncated = false)
    {
    }

    /**
     * @return list<KadastraalOnroerendeZaak>
     */
    public function zaken(): array
    {
        return $this->zaken;
    }

    public function truncated(): bool
    {
        return $this->truncated;
    }

    /**
     * @return list<string>
     */
    public function kadastraleIdentificaties(): array
    {
        return array_map(static fn (KadastraalOnroerendeZaak $zaak): string => $zaak->identificatie, $this->zaken);
    }

    /**
     * All BAG nummeraanduidingen of all parcels, unique, in order of appearance.
     *
     * @return list<string>
     */
    public function nummeraanduidingIdentificaties(): array
    {
        $ids = [];

        foreach ($this->zaken as $zaak) {
            foreach ($zaak->nummeraanduidingIdentificaties as $id) {
                if (! in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    /**
     * Parcels without an address (e.g. land); these cannot be found in the WOZ API.
     */
    public function zakenWithoutAddress(): int
    {
        return count(array_filter($this->zaken, static fn (KadastraalOnroerendeZaak $zaak): bool => ! $zaak->hasAddress()));
    }
}
