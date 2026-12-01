<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Prefill;

use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Prefill\PrefillServiceProvider;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class PrefillServiceProviderTest extends TestCase
{
    private const BRK = [
        'owc-woz-brk-enabled' => '1',
        'owc-woz-brk-base-url' => 'https://lab.api.mijniconnect.nl/iconnect/apihcbrk/v2',
        'owc-woz-brk-api-key' => 'brk-key',
        'owc-woz-oin-number' => '00000001234567890000',
    ];

    public function test_boot_registers_notice(): void
    {
        $provider = $this->provider();
        WP_Mock::expectActionAdded('admin_notices', [$provider, 'prefillUnavailableNotice']);

        $provider->boot();

        $this->addToAssertionCount(1);
    }

    public function test_notice_when_digid_has_no_source(): void
    {
        $this->mockAdmin('plugins', []);

        $output = $this->notice();

        $this->assertStringContainsString('notice-warning', $output);
        $this->assertStringContainsString('activeer de plugin Prefill Gravity Forms', $output);
    }

    public function test_no_notice_when_brk_is_configured(): void
    {
        $this->mockAdmin('plugins', self::BRK);

        $this->assertSame('', $this->notice());
    }

    public function test_no_notice_on_other_screens(): void
    {
        $this->mockAdmin('edit-post', []);

        $this->assertSame('', $this->notice());
    }

    public function test_notice_can_be_disabled_with_filter(): void
    {
        $this->mockAdmin('dashboard', []);
        WP_Mock::onFilter('owcwoz::notice/prefill-unavailable')->with(true)->reply(false);

        $this->assertSame('', $this->notice());
    }

    private function provider(): PrefillServiceProvider
    {
        return new PrefillServiceProvider(Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs'));
    }

    /**
     * @param array<string, string> $options
     */
    private function mockAdmin(string $screen, array $options): void
    {
        WP_Mock::userFunction('is_admin', ['return' => true]);
        WP_Mock::userFunction('current_user_can', ['return' => true]);
        WP_Mock::userFunction('get_current_screen', ['return' => (object) ['id' => $screen]]);
        WP_Mock::userFunction('get_option', ['return' => $options]);
        WP_Mock::userFunction('admin_url', ['return' => 'https://example.test/wp-admin/admin.php?page=gf_settings&subview=owc-woz']);
    }

    private function notice(): string
    {
        ob_start();
        $this->provider()->prefillUnavailableNotice();

        return (string) ob_get_clean();
    }
}
