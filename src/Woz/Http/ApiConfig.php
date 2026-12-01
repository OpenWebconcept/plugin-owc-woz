<?php

declare(strict_types=1);

namespace OWC\Woz\Http;

use OWC\Woz\GravityForms\GravityFormsSettings;

/**
 * Connection settings for one iConnect API (WOZ or BRK). Certificates and OIN are shared.
 */
final class ApiConfig
{
    public const WOZ = 'WOZ';
    public const BRK = 'BRK';

    /**
     * @param array<string, string> $extraHeaders
     */
    public function __construct(
        private string $name,
        private string $baseUrl,
        private string $apiKey,
        private bool $enabled = true,
        private array $extraHeaders = [],
    ) {
    }

    public static function woz(GravityFormsSettings $settings): self
    {
        return new self(self::WOZ, $settings->baseUrl(), $settings->apiKey());
    }

    public static function brk(GravityFormsSettings $settings): self
    {
        return new self(
            self::BRK,
            $settings->brkBaseUrl(),
            $settings->brkApiKey(),
            $settings->brkEnabled(),
            // Coordinates in the RD system; without it a response with geometry can be refused (412).
            ['Accept-Crs' => 'epsg:28992']
        );
    }

    public function name(): string
    {
        return $this->name;
    }

    public function baseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    /**
     * @return array<string, string>
     */
    public function extraHeaders(): array
    {
        return $this->extraHeaders;
    }

    public function isConfigured(): bool
    {
        return $this->enabled && '' !== $this->baseUrl() && '' !== $this->apiKey;
    }
}
