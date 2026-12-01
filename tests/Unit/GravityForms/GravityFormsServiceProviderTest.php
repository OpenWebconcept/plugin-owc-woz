<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\GravityForms;

use GFAddOn;
use GFForms;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\GravityForms\GravityFormsAddon;
use OWC\Woz\GravityForms\GravityFormsServiceProvider;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class GravityFormsServiceProviderTest extends TestCase
{
    private const CONFIGURED = [
        'owc-woz-base-url' => 'https://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1',
        'owc-woz-api-key' => 'key',
        'owc-woz-oin-number' => '00000001234567890000',
        'owc-woz-ca-certificate' => 'no-certificate',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        GFAddOn::$registered = [];
        GFForms::$addonFrameworkIncluded = false;
    }

    public function test_register_registers_addon_and_notice(): void
    {
        WP_Mock::expectActionAdded('admin_notices', [WP_Mock\Functions::type(GravityFormsServiceProvider::class), 'caCertificateNotice']);

        $this->provider()->register();

        $this->assertTrue(GFForms::$addonFrameworkIncluded);
        $this->assertSame([GravityFormsAddon::class], GFAddOn::$registered);
    }

    public function test_register_without_gravity_forms_does_not_fail(): void
    {
        $provider = new class(Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs')) extends GravityFormsServiceProvider {
            protected function addonFrameworkAvailable(): bool
            {
                return false;
            }
        };

        $provider->register();

        $this->assertFalse(GFForms::$addonFrameworkIncluded);
        $this->assertSame([], GFAddOn::$registered);
    }

    public function test_ca_notice_for_administrator_without_ca_certificate(): void
    {
        $this->mockNotice(true, self::CONFIGURED);

        $output = $this->captureNotice();

        $this->assertStringContainsString('notice-warning', $output);
        $this->assertStringContainsString('geen CA-certificaat', $output);
        $this->assertStringContainsString('page=gf_settings&amp;subview=owc-woz', $output);
    }

    public function test_no_ca_notice_for_editor(): void
    {
        $this->mockNotice(false, self::CONFIGURED);

        $this->assertSame('', $this->captureNotice());
    }

    public function test_no_ca_notice_when_ca_certificate_is_set(): void
    {
        $this->mockNotice(true, ['owc-woz-ca-certificate' => dirname(__DIR__, 2) . '/Fixtures/certificates/a.crt'] + self::CONFIGURED);

        $this->assertSame('', $this->captureNotice());
    }

    public function test_no_ca_notice_when_not_configured(): void
    {
        $this->mockNotice(true, ['owc-woz-api-key' => ''] + self::CONFIGURED);

        $this->assertSame('', $this->captureNotice());
    }

    private function provider(): GravityFormsServiceProvider
    {
        return new GravityFormsServiceProvider(Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs'));
    }

    /**
     * @param array<string, string> $options
     */
    private function mockNotice(bool $isAdministrator, array $options): void
    {
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES);

        WP_Mock::userFunction('current_user_can', ['args' => ['manage_options'], 'return' => $isAdministrator]);
        WP_Mock::userFunction('get_option', ['return' => $options]);
        WP_Mock::userFunction('admin_url', ['return' => 'https://example.test/wp-admin/admin.php?page=gf_settings&subview=owc-woz']);
        WP_Mock::userFunction('esc_html', ['return' => $escape]);
        WP_Mock::userFunction('esc_attr', ['return' => $escape]);
        WP_Mock::userFunction('esc_url', ['return' => $escape]);
    }

    private function captureNotice(): string
    {
        ob_start();
        $this->provider()->caCertificateNotice();

        return (string) ob_get_clean();
    }
}
