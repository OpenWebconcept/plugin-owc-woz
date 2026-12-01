<?php

declare(strict_types=1);

namespace OWC\Woz\GravityForms;

/**
 * Typed read access to the settings of the OWC WOZ Gravity Forms add-on.
 */
final class GravityFormsSettings
{
    public const OPTION_NAME = 'gravityformsaddon_owc-woz_settings';
    public const PREFIX = 'owc-woz-';
    public const NO_CERTIFICATE = 'no-certificate';

    /**
     * @param array<mixed> $options
     */
    private function __construct(private array $options)
    {
    }

    public static function make(): self
    {
        $options = get_option(self::OPTION_NAME, []);

        return new self(is_array($options) ? $options : []);
    }

    /**
     * @param array<mixed> $options
     */
    public static function fromArray(array $options): self
    {
        return new self($options);
    }

    /**
     * Raw setting value as string, by name without prefix.
     */
    public function get(string $key): string
    {
        $value = $this->options[self::PREFIX . $key] ?? '';

        if (is_bool($value)) {
            return $value ? '1' : '';
        }

        return is_scalar($value) ? (string) $value : '';
    }

    public function baseUrl(): string
    {
        return rtrim(trim($this->get('base-url')), '/');
    }

    public function apiKey(): string
    {
        return trim($this->get('api-key'));
    }

    public function oin(): string
    {
        return trim($this->get('oin-number'));
    }

    public function requestsDisabled(): bool
    {
        return $this->flag('disable-requests');
    }

    public function brkEnabled(): bool
    {
        return $this->flag('brk-enabled');
    }

    public function brkBaseUrl(): string
    {
        return rtrim(trim($this->get('brk-base-url')), '/');
    }

    public function brkApiKey(): string
    {
        return trim($this->get('brk-api-key'));
    }

    public function loggingEnabled(): bool
    {
        return $this->flag('logging-enabled');
    }

    public function certificatesRootPath(): string
    {
        return trim($this->get('location-root-path-certificates'));
    }

    public function publicCertificate(): string
    {
        return $this->certificatePath('public-certificate');
    }

    public function privateKey(): string
    {
        return $this->certificatePath('private-certificate');
    }

    public function caCertificate(): string
    {
        return $this->certificatePath('ca-certificate');
    }

    public function passphrase(): string
    {
        return $this->get('passphrase');
    }

    public function hasCaCertificate(): bool
    {
        return '' !== $this->caCertificate();
    }

    public function hasClientCertificate(): bool
    {
        return '' !== $this->publicCertificate() && '' !== $this->privateKey();
    }

    /**
     * The WOZ API can be called: base URL, API key and OIN are set.
     */
    public function isConfigured(): bool
    {
        return '' !== $this->baseUrl() && '' !== $this->apiKey() && '' !== $this->oin();
    }

    /**
     * The BRK route is enabled and the BRK API can be called.
     */
    public function isBrkConfigured(): bool
    {
        return $this->brkEnabled() && '' !== $this->brkBaseUrl() && '' !== $this->brkApiKey() && '' !== $this->oin();
    }

    private function flag(string $key): bool
    {
        $value = $this->options[self::PREFIX . $key] ?? null;

        return true === $value || '1' === $value;
    }

    /**
     * Path of a selected certificate, or '' when none is selected or the file is not readable.
     */
    private function certificatePath(string $key): string
    {
        $path = $this->get($key);

        if ('' === $path || self::NO_CERTIFICATE === $path || ! is_file($path) || ! is_readable($path)) {
            return '';
        }

        return $path;
    }
}
