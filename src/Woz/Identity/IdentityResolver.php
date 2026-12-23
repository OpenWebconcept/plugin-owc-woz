<?php

declare(strict_types=1);

namespace OWC\Woz\Identity;

use OWC\Woz\Identity\Sources\IdentitySourceInterface;

/**
 * Determines who is logged in. eHerkenning (KvK) takes precedence over DigiD (BSN).
 * Only session sources and (outside production) environment variables are used, never request input.
 */
class IdentityResolver
{
    private bool $resolved = false;
    private ?Identity $identity = null;

    /**
     * @param list<IdentitySourceInterface> $sources In order of preference.
     */
    public function __construct(private array $sources)
    {
    }

    public function resolve(): ?Identity
    {
        if ($this->resolved) {
            return $this->identity;
        }

        $this->resolved = true;
        $identity = $this->fromEnvironment() ?? $this->fromSources();
        $filtered = apply_filters('owcwoz::identity/resolved', $identity);

        return $this->identity = (null === $filtered || $filtered instanceof Identity) ? $filtered : $identity;
    }

    public function isLoggedIn(): bool
    {
        return null !== $this->resolve();
    }

    /**
     * Digits only; 1 to 8 digits are left-padded with zeros to 9 digits. Anything else gives ''.
     */
    public static function normalizeBsn(string $raw): string
    {
        $bsn = trim($raw);

        if (1 !== preg_match('/^\d{1,9}$/', $bsn)) {
            return '';
        }

        return str_pad($bsn, 9, '0', STR_PAD_LEFT);
    }

    public static function normalizeKvk(string $raw): string
    {
        $kvk = trim($raw);

        return 1 === preg_match('/^\d{8}$/', $kvk) ? $kvk : '';
    }

    /**
     * Development overrides OWC_WOZ_FAKE_KVK / OWC_WOZ_FAKE_BSN, only in a local or development environment.
     */
    private function fromEnvironment(): ?Identity
    {
        if (! in_array(wp_get_environment_type(), ['local', 'development'], true)) {
            return null;
        }

        $kvk = self::normalizeKvk($this->environmentValue('OWC_WOZ_FAKE_KVK'));

        if ('' !== $kvk) {
            return Identity::kvk($kvk);
        }

        $bsn = self::normalizeBsn($this->environmentValue('OWC_WOZ_FAKE_BSN'));

        return '' !== $bsn ? Identity::bsn($bsn) : null;
    }

    private function environmentValue(string $name): string
    {
        $value = $_ENV[$name] ?? getenv($name);

        return is_string($value) ? $value : '';
    }

    private function fromSources(): ?Identity
    {
        foreach ($this->sources as $source) {
            $kvk = self::normalizeKvk($source->kvk());

            if ('' !== $kvk) {
                return Identity::kvk($kvk);
            }
        }

        foreach ($this->sources as $source) {
            $bsn = self::normalizeBsn($source->bsn());

            if ('' !== $bsn) {
                return Identity::bsn($bsn);
            }
        }

        return null;
    }
}
