<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\GravityForms;

use OWC\Woz\GravityForms\GravityFormsSettings;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class GravityFormsSettingsTest extends TestCase
{
    private const OIN = '00000001234567890000';

    public function test_base_url_is_trimmed_without_trailing_slash(): void
    {
        $settings = GravityFormsSettings::fromArray(['owc-woz-base-url' => ' https://x/v1/ ', 'owc-woz-brk-base-url' => 'https://y/v2/']);

        $this->assertSame('https://x/v1', $settings->baseUrl());
        $this->assertSame('https://y/v2', $settings->brkBaseUrl());
    }

    public function test_flags_are_only_true_for_one_or_true(): void
    {
        $this->assertTrue(GravityFormsSettings::fromArray(['owc-woz-disable-requests' => '1'])->requestsDisabled());
        $this->assertTrue(GravityFormsSettings::fromArray(['owc-woz-logging-enabled' => true])->loggingEnabled());
        $this->assertFalse(GravityFormsSettings::fromArray(['owc-woz-brk-enabled' => 'yes'])->brkEnabled());
        $this->assertFalse(GravityFormsSettings::fromArray(['owc-woz-brk-enabled' => '0'])->brkEnabled());
        $this->assertFalse(GravityFormsSettings::fromArray([])->requestsDisabled());
    }

    public function test_is_configured_requires_base_url_api_key_and_oin(): void
    {
        $complete = ['owc-woz-base-url' => 'https://x/v1', 'owc-woz-api-key' => 'key', 'owc-woz-oin-number' => self::OIN];

        $this->assertTrue(GravityFormsSettings::fromArray($complete)->isConfigured());

        foreach (array_keys($complete) as $missing) {
            $options = $complete;
            unset($options[$missing]);
            $this->assertFalse(GravityFormsSettings::fromArray($options)->isConfigured(), $missing);
        }
    }

    public function test_is_brk_configured(): void
    {
        $brk = [
            'owc-woz-brk-enabled' => '1',
            'owc-woz-brk-base-url' => 'https://y/v2',
            'owc-woz-brk-api-key' => 'brk-key',
            'owc-woz-oin-number' => self::OIN,
        ];

        $this->assertTrue(GravityFormsSettings::fromArray($brk)->isBrkConfigured());
        $this->assertFalse(GravityFormsSettings::fromArray(['owc-woz-brk-enabled' => '0'] + $brk)->isBrkConfigured());
        $this->assertFalse(GravityFormsSettings::fromArray(['owc-woz-brk-base-url' => ''] + $brk)->isBrkConfigured());
        $this->assertFalse(GravityFormsSettings::fromArray(['owc-woz-brk-api-key' => ''] + $brk)->isBrkConfigured());
        $this->assertFalse(GravityFormsSettings::fromArray(['owc-woz-oin-number' => ''] + $brk)->isBrkConfigured());
    }

    public function test_certificate_getters(): void
    {
        $existing = dirname(__DIR__, 2) . '/Fixtures/certificates/a.crt';
        $settings = GravityFormsSettings::fromArray([
            'owc-woz-public-certificate' => $existing,
            'owc-woz-private-certificate' => dirname(__DIR__, 2) . '/Fixtures/certificates/c.key',
            'owc-woz-ca-certificate' => 'no-certificate',
        ]);

        $this->assertSame($existing, $settings->publicCertificate());
        $this->assertTrue($settings->hasClientCertificate());
        $this->assertSame('', $settings->caCertificate());
        $this->assertFalse($settings->hasCaCertificate());

        $this->assertSame('', GravityFormsSettings::fromArray(['owc-woz-ca-certificate' => '/does/not/exist.crt'])->caCertificate());
        $this->assertSame('', GravityFormsSettings::fromArray([])->publicCertificate());
        $this->assertFalse(GravityFormsSettings::fromArray(['owc-woz-public-certificate' => $existing])->hasClientCertificate());
    }

    public function test_passphrase_is_not_trimmed(): void
    {
        $this->assertSame(' geheim ', GravityFormsSettings::fromArray(['owc-woz-passphrase' => ' geheim '])->passphrase());
    }

    public function test_make_treats_non_array_option_as_empty(): void
    {
        WP_Mock::userFunction('get_option', ['args' => [GravityFormsSettings::OPTION_NAME, []], 'return' => false]);

        $this->assertSame('', GravityFormsSettings::make()->baseUrl());
    }
}
