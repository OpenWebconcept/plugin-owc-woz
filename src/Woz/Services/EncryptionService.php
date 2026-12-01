<?php

declare(strict_types=1);

namespace OWC\Woz\Services;

use JsonException;
use OWC\Woz\Exceptions\EncryptionException;

/**
 * AES-256-GCM encryption of JSON-serialisable arrays. The key comes from OWC_WOZ_CACHE_ENCRYPTION_KEY (wp-config.php).
 */
final class EncryptionService
{
    public const MIN_KEY_LENGTH = 32;

    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    private string $key;

    public function __construct(?string $key = null)
    {
        if (null === $key && defined('OWC_WOZ_CACHE_ENCRYPTION_KEY')) {
            $constant = constant('OWC_WOZ_CACHE_ENCRYPTION_KEY');
            $key = is_string($constant) ? $constant : '';
        }

        $this->key = $key ?? '';
    }

    public function isConfigured(): bool
    {
        return self::MIN_KEY_LENGTH <= strlen($this->key);
    }

    /**
     * The configured secret, used for keyed hashing of cache names.
     *
     * @throws EncryptionException When no valid key is configured.
     */
    public function secret(): string
    {
        $this->assertConfigured();

        return $this->key;
    }

    /**
     * @param array<mixed> $data
     * @param string $aad Additional authenticated data; the same value is required to decrypt.
     *
     * @throws EncryptionException
     */
    public function encrypt(array $data, string $aad = ''): string
    {
        $this->assertConfigured();

        try {
            $plaintext = json_encode($data, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new EncryptionException('Data cannot be encoded as JSON.');
        }

        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $this->rawKey(), OPENSSL_RAW_DATA, $iv, $tag, $aad, self::TAG_LENGTH);

        if (false === $ciphertext) {
            throw new EncryptionException('Encryption failed.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    /**
     * @return array<mixed>
     *
     * @throws EncryptionException On an invalid payload, wrong key or AAD, or data that is not a JSON array.
     */
    public function decrypt(string $payload, string $aad = ''): array
    {
        $this->assertConfigured();

        $raw = base64_decode($payload, true);

        if (false === $raw || strlen($raw) <= self::IV_LENGTH + self::TAG_LENGTH) {
            throw new EncryptionException('Invalid encrypted payload.');
        }

        $iv = substr($raw, 0, self::IV_LENGTH);
        $tag = substr($raw, self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($raw, self::IV_LENGTH + self::TAG_LENGTH);
        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $this->rawKey(), OPENSSL_RAW_DATA, $iv, $tag, $aad);

        if (false === $plaintext) {
            throw new EncryptionException('Decryption failed.');
        }

        $data = json_decode($plaintext, true);

        if (! is_array($data)) {
            throw new EncryptionException('Decrypted data is not a JSON array.');
        }

        return $data;
    }

    private function rawKey(): string
    {
        return hash('sha256', $this->key, true);
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new EncryptionException(sprintf('OWC_WOZ_CACHE_ENCRYPTION_KEY is missing or shorter than %d characters.', self::MIN_KEY_LENGTH));
        }
    }
}
