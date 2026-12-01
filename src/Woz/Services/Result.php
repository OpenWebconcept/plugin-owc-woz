<?php

declare(strict_types=1);

namespace OWC\Woz\Services;

use OWC\Woz\Models\WozObject;

/**
 * Outcome of retrieving the WOZ objects of the logged-in user, with a distinct message per status.
 * An error never looks like "no objects found".
 */
final class Result
{
    public const STATUS_OK = 'ok';
    public const STATUS_EMPTY = 'empty';
    public const STATUS_UNAUTHENTICATED = 'unauthenticated';
    public const STATUS_UNAVAILABLE = 'unavailable';
    public const STATUS_ERROR = 'error';

    /**
     * @param list<WozObject> $objects
     */
    private function __construct(
        private string $status,
        private array $objects = [],
        private ?string $identityType = null,
        private bool $partial = false,
    ) {
    }

    /**
     * @param array<mixed> $objects Anything that is not a valid WozObject is left out.
     * @param bool $partial A source failed while others returned objects; without objects this becomes an error.
     */
    public static function fromObjects(array $objects, string $identityType, bool $partial = false): self
    {
        $valid = array_values(array_filter(
            $objects,
            static fn (mixed $object): bool => $object instanceof WozObject && $object->isValid()
        ));

        if ([] === $valid) {
            return $partial ? new self(self::STATUS_ERROR, [], $identityType) : new self(self::STATUS_EMPTY, [], $identityType);
        }

        return new self(self::STATUS_OK, $valid, $identityType, $partial);
    }

    public static function unauthenticated(): self
    {
        return new self(self::STATUS_UNAUTHENTICATED);
    }

    public static function unavailable(): self
    {
        return new self(self::STATUS_UNAVAILABLE);
    }

    public static function error(): self
    {
        return new self(self::STATUS_ERROR);
    }

    public function status(): string
    {
        return $this->status;
    }

    /**
     * @return list<WozObject> Empty unless the status is ok.
     */
    public function objects(): array
    {
        return $this->objects;
    }

    public function identityType(): ?string
    {
        return $this->identityType;
    }

    public function isOk(): bool
    {
        return self::STATUS_OK === $this->status;
    }

    public function isPartial(): bool
    {
        return $this->isOk() && $this->partial;
    }

    /**
     * Message for the visitor (plain text); empty for ok.
     */
    public function message(): string
    {
        $message = match ($this->status) {
            self::STATUS_UNAUTHENTICATED => __('Log in met DigiD of eHerkenning om uw WOZ-gegevens te bekijken.', 'owc-woz'),
            self::STATUS_UNAVAILABLE => __('WOZ-gegevens zijn op dit moment niet beschikbaar.', 'owc-woz'),
            self::STATUS_ERROR => __('Uw WOZ-gegevens konden niet worden opgehaald. Probeer het later opnieuw.', 'owc-woz'),
            self::STATUS_EMPTY => 'kvk' === $this->identityType
                ? __('Er zijn geen WOZ-objecten gevonden op naam van de organisatie.', 'owc-woz')
                : __('Er zijn geen WOZ-objecten gevonden.', 'owc-woz'),
            default => '',
        };

        $filtered = apply_filters('owcwoz::result/message', $message, $this->status, $this->identityType);

        return is_string($filtered) ? $filtered : $message;
    }

    /**
     * Notice shown above the table when not all sources could be queried; empty otherwise.
     */
    public function partialMessage(): string
    {
        if (! $this->isPartial()) {
            return '';
        }

        $message = __('Mogelijk worden niet al uw WOZ-objecten getoond. Probeer het later opnieuw.', 'owc-woz');
        $filtered = apply_filters('owcwoz::result/partial-message', $message);

        return is_string($filtered) ? $filtered : $message;
    }
}
