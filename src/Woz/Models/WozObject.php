<?php

declare(strict_types=1);

namespace OWC\Woz\Models;

/**
 * A WOZ object from the HAL response: identification, address and values.
 * Owner and occupant data (belanghebbenden) is deliberately never mapped.
 */
final class WozObject
{
    /**
     * @param list<WozWaarde> $waarden
     * @param list<string> $kadastraleIdentificaties
     */
    public function __construct(
        public readonly string $identificatie,
        public readonly string $straat,
        public readonly ?int $huisnummer,
        public readonly string $huisletter,
        public readonly string $huisnummertoevoeging,
        public readonly string $postcode,
        public readonly string $woonplaats,
        public readonly array $waarden,
        public readonly array $kadastraleIdentificaties,
    ) {
    }

    /**
     * @param array<mixed> $data One element of _embedded.wozObjecten.
     */
    public static function fromArray(array $data): self
    {
        $aanduiding = is_array($data['aanduiding'] ?? null) ? $data['aanduiding'] : [];

        return new self(
            self::string($data['identificatie'] ?? null),
            self::string($aanduiding['straat'] ?? $aanduiding['straatnaam'] ?? null),
            self::houseNumber($aanduiding['huisnummer'] ?? null),
            self::string($aanduiding['huisletter'] ?? null),
            self::string($aanduiding['huisnummertoevoeging'] ?? null),
            strtoupper(str_replace(' ', '', self::string($aanduiding['postcode'] ?? null))),
            self::string($aanduiding['woonplaats'] ?? $aanduiding['woonplaatsnaam'] ?? null),
            self::waarden($data['waarden'] ?? null),
            self::kadastraleIdentificaties($data['kadastraalOnroerendeZaken'] ?? null),
        );
    }

    /**
     * Same structure as the API response, limited to the mapped fields (round-trips with fromArray()).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identificatie' => $this->identificatie,
            'aanduiding' => [
                'straat' => $this->straat,
                'huisnummer' => $this->huisnummer,
                'huisletter' => $this->huisletter,
                'huisnummertoevoeging' => $this->huisnummertoevoeging,
                'postcode' => $this->postcode,
                'woonplaats' => $this->woonplaats,
            ],
            'waarden' => array_map(static fn (WozWaarde $waarde): array => $waarde->toArray(), $this->waarden),
            'kadastraalOnroerendeZaken' => array_map(static fn (string $id): array => ['identificatie' => $id], $this->kadastraleIdentificaties),
        ];
    }

    public function isValid(): bool
    {
        return '' !== $this->identificatie;
    }

    /**
     * For example "Voorbeeldstraat 12A-2, 1234 AB Voorbeeldstad". Plain text; escaping is up to the view.
     */
    public function addressLine(): string
    {
        $number = null === $this->huisnummer ? '' : $this->huisnummer . $this->huisletter;

        if ('' !== $number && '' !== $this->huisnummertoevoeging) {
            $number .= '-' . $this->huisnummertoevoeging;
        }

        $parts = array_filter([
            trim($this->straat . ' ' . $number),
            trim($this->formattedPostcode() . ' ' . $this->woonplaats),
        ], static fn (string $part): bool => '' !== $part);

        if ([] === $parts) {
            return sprintf(__('WOZ-object %s', 'owc-woz'), $this->identificatie);
        }

        return implode(', ', $parts);
    }

    /**
     * The value with the most recent valuation date; on equal dates the first one. Null when there is none.
     */
    public function latestWaarde(): ?WozWaarde
    {
        $latest = null;

        foreach ($this->waarden as $waarde) {
            if (null === $waarde->waardepeildatum) {
                continue;
            }

            if (null === $latest || $waarde->waardepeildatum > $latest->waardepeildatum) {
                $latest = $waarde;
            }
        }

        return $latest;
    }

    public function hasKadastraleGegevens(): bool
    {
        return [] !== $this->kadastraleIdentificaties;
    }

    /**
     * Whether this object is linked to at least one of the given cadastral parcels (BRK cross-check).
     *
     * @param list<string> $identificaties
     */
    public function belongsToAnyKadastraleZaak(array $identificaties): bool
    {
        $own = array_map([self::class, 'digits'], $this->kadastraleIdentificaties);

        foreach ($identificaties as $identificatie) {
            $digits = self::digits($identificatie);

            if ('' !== $digits && in_array($digits, $own, true)) {
                return true;
            }
        }

        return false;
    }

    private function formattedPostcode(): string
    {
        if (1 === preg_match('/^(\d{4})([A-Z]{2})$/', $this->postcode, $matches)) {
            return $matches[1] . ' ' . $matches[2];
        }

        return $this->postcode;
    }

    private static function digits(string $value): string
    {
        return (string) preg_replace('/\D/', '', trim($value));
    }

    private static function string(mixed $value): string
    {
        return is_string($value) || is_int($value) ? trim((string) $value) : '';
    }

    private static function houseNumber(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && 1 === preg_match('/^\d+$/', trim($value)) ? (int) trim($value) : null;
    }

    /**
     * @return list<WozWaarde>
     */
    private static function waarden(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $waarden = [];

        foreach ($value as $waarde) {
            if (is_array($waarde)) {
                $waarden[] = WozWaarde::fromArray($waarde);
            }
        }

        return $waarden;
    }

    /**
     * @return list<string>
     */
    private static function kadastraleIdentificaties(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $identificaties = [];

        foreach ($value as $zaak) {
            $id = is_array($zaak) ? self::string($zaak['identificatie'] ?? null) : '';

            if ('' !== $id && ! in_array($id, $identificaties, true)) {
                $identificaties[] = $id;
            }
        }

        return $identificaties;
    }
}
