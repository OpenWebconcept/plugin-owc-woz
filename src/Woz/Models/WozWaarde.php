<?php

declare(strict_types=1);

namespace OWC\Woz\Models;

use DateTimeImmutable;
use DateTimeZone;

/**
 * One assessed WOZ value (vastgestelde waarde) with its valuation date (waardepeildatum).
 */
final class WozWaarde
{
    private const NO_VALUE = '—';

    public function __construct(
        public readonly ?int $vastgesteldeWaarde,
        public readonly ?DateTimeImmutable $waardepeildatum,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(self::toInt($data['vastgesteldeWaarde'] ?? null), self::toDate($data['waardepeildatum'] ?? null));
    }

    /**
     * @return array{vastgesteldeWaarde: int|null, waardepeildatum: string|null}
     */
    public function toArray(): array
    {
        return [
            'vastgesteldeWaarde' => $this->vastgesteldeWaarde,
            'waardepeildatum' => $this->waardepeildatum?->format('Y-m-d'),
        ];
    }

    /**
     * For example "€ 310.000", or "—" when unknown. Always Dutch notation (dot as thousands separator),
     * independent of the site language: number_format_i18n() would give "€ 310,000" on an English site.
     */
    public function formattedValue(): string
    {
        if (null === $this->vastgesteldeWaarde) {
            return self::NO_VALUE;
        }

        return sprintf(__('€ %s', 'owc-woz'), number_format($this->vastgesteldeWaarde, 0, ',', '.'));
    }

    /**
     * For example "1-1-2025", or "—" when unknown.
     */
    public function formattedDate(): string
    {
        if (null === $this->waardepeildatum) {
            return self::NO_VALUE;
        }

        return date_i18n('j-n-Y', $this->waardepeildatum->getTimestamp());
    }

    private static function toInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && 1 === preg_match('/^-?\d+$/', trim($value)) ? (int) trim($value) : null;
    }

    private static function toDate(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || 1 !== preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));

        // Reject dates that PHP silently rolls over, such as 2025-13-45.
        return false !== $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
