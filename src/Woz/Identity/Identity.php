<?php

declare(strict_types=1);

namespace OWC\Woz\Identity;

use InvalidArgumentException;

/**
 * The logged-in party: an organisation (KvK number, eHerkenning) or a citizen (BSN, DigiD).
 * The value is never exposed through string conversion or debug output.
 */
final class Identity
{
    public const TYPE_KVK = 'kvk';
    public const TYPE_BSN = 'bsn';

    private function __construct(private string $type, private string $value)
    {
    }

    /**
     * @throws InvalidArgumentException When the KvK number is not exactly 8 digits.
     */
    public static function kvk(string $kvk): self
    {
        if (1 !== preg_match('/^\d{8}$/', $kvk)) {
            throw new InvalidArgumentException('Invalid KvK number.');
        }

        return new self(self::TYPE_KVK, $kvk);
    }

    /**
     * @throws InvalidArgumentException When the BSN is not exactly 9 digits.
     */
    public static function bsn(string $bsn): self
    {
        if (1 !== preg_match('/^\d{9}$/', $bsn)) {
            throw new InvalidArgumentException('Invalid BSN.');
        }

        return new self(self::TYPE_BSN, $bsn);
    }

    public function type(): string
    {
        return $this->type;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function isKvk(): bool
    {
        return self::TYPE_KVK === $this->type;
    }

    public function isBsn(): bool
    {
        return self::TYPE_BSN === $this->type;
    }

    /**
     * @return array{type: string, value: string}
     */
    public function __debugInfo(): array
    {
        return ['type' => $this->type, 'value' => '[redacted]'];
    }
}
