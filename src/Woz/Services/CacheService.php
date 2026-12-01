<?php

declare(strict_types=1);

namespace OWC\Woz\Services;

use OWC\Woz\Exceptions\EncryptionException;
use OWC\Woz\Traits\Logger;

/**
 * Encrypted transient cache per identity. Disabled without encryption key or with a TTL of 0.
 */
final class CacheService
{
    use Logger;

    private const PREFIX = 'owcwoz_';

    public function __construct(private EncryptionService $encryption)
    {
    }

    public function isEnabled(): bool
    {
        return $this->encryption->isConfigured() && 0 < $this->ttl();
    }

    /**
     * Transient name: keyed hash, so the identity cannot be recovered from wp_options.
     */
    public function key(string $type, string $identification): string
    {
        return self::PREFIX . hash_hmac('sha256', 'v1|' . $type . '|' . $identification, $this->encryption->secret());
    }

    /**
     * @return array<mixed>|null Null on a cache miss or when the cache is disabled.
     */
    public function get(string $type, string $identification): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $key = $this->key($type, $identification);
        $payload = get_transient($key);

        if (! is_string($payload) || '' === $payload) {
            return null;
        }

        try {
            return $this->encryption->decrypt($payload, $key);
        } catch (EncryptionException $e) {
            delete_transient($key);
            $this->logException($e, ['cache' => 'get']);

            return null;
        }
    }

    /**
     * @param array<mixed> $data
     */
    public function set(string $type, string $identification, array $data): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $key = $this->key($type, $identification);

        try {
            set_transient($key, $this->encryption->encrypt($data, $key), $this->ttl());
        } catch (EncryptionException $e) {
            $this->logException($e, ['cache' => 'set']);
        }
    }

    public function forget(string $type, string $identification): void
    {
        if ($this->encryption->isConfigured()) {
            delete_transient($this->key($type, $identification));
        }
    }

    private function ttl(): int
    {
        $ttl = apply_filters('owcwoz::cache/ttl', HOUR_IN_SECONDS);

        return is_int($ttl) ? $ttl : HOUR_IN_SECONDS;
    }
}
