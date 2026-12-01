<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Foundation;

use LogicException;
use OWC\Woz\Foundation\Config;
use function OWC\Woz\Foundation\Helpers\app;
use function OWC\Woz\Foundation\Helpers\config;
use function OWC\Woz\Foundation\Helpers\resolve;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Tests\Stubs\Providers\SpyProvider;
use OWC\Woz\Tests\TestCase;

use stdClass;
use WP_Mock;
use WP_Mock\Functions;

final class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SpyProvider::$log = [];
    }

    public function test_boot_registers_then_boots_providers(): void
    {
        $this->expectTextDomainLoaded(1);

        $this->assertTrue($this->plugin()->boot());
        $this->assertSame(['register', 'boot'], SpyProvider::$log);
    }

    public function test_provider_that_is_not_a_service_provider_throws(): void
    {
        $plugin = $this->plugin();
        $this->config($plugin)->set('core.providers', [stdClass::class]);
        $this->expectTextDomainLoaded(1);

        $this->expectException(LogicException::class);

        $plugin->boot();
    }

    public function test_boot_without_providers_returns_true(): void
    {
        $plugin = $this->plugin();
        $this->config($plugin)->set('core.providers', []);
        $this->expectTextDomainLoaded(1);

        $this->assertTrue($plugin->boot());
        $this->assertSame([], SpyProvider::$log);
    }

    public function test_boot_fails_without_deactivating_when_gravity_forms_is_inactive(): void
    {
        $plugin = $this->plugin();
        $this->config($plugin)->set('core.dependencies', [[
            'type' => 'plugin',
            'label' => 'Gravity Forms',
            'version' => '>=2.7',
            'file' => 'gravityforms/gravityforms.php',
        ]]);

        WP_Mock::userFunction('is_plugin_active', ['return' => false]);
        WP_Mock::userFunction('deactivate_plugins', ['times' => 0]);
        WP_Mock::expectActionAdded('admin_notices', Functions::type('callable'));
        $this->expectTextDomainLoaded(0);

        $this->assertFalse($plugin->boot());
        $this->assertSame([], SpyProvider::$log);
    }

    public function test_core_config_is_protected_after_boot(): void
    {
        $plugin = $this->plugin();
        $this->expectTextDomainLoaded(1);
        $plugin->boot();

        $this->config($plugin)->set('core.providers', []);

        $this->assertSame([SpyProvider::class], $this->config($plugin)->get('core.providers'));
    }

    public function test_resource_url_points_to_build_directory(): void
    {
        WP_Mock::userFunction('plugins_url', [
            'times' => 1,
            'args' => ['build/x.js', OWC_WOZ_PLUGIN_FILE],
            'return' => 'https://example.test/wp-content/plugins/owc-woz/build/x.js',
        ]);
        WP_Mock::userFunction('plugins_url', [
            'times' => 1,
            'args' => ['build/woz-objects-table/index.js', OWC_WOZ_PLUGIN_FILE],
            'return' => 'url-2',
        ]);

        $plugin = $this->plugin();

        $this->assertSame('https://example.test/wp-content/plugins/owc-woz/build/x.js', $plugin->resourceUrl('x.js'));
        $this->assertSame('url-2', $plugin->resourceUrl('index.js', '/woz-objects-table/'));
    }

    public function test_asset_version_falls_back_to_plugin_version(): void
    {
        $this->assertSame(OWC_WOZ_VERSION, $this->plugin()->assetVersion('does-not-exist'));
    }

    public function test_container_exposes_plugin_and_config(): void
    {
        $plugin = $this->plugin();

        $this->assertSame($plugin, app());
        $this->assertSame($plugin, resolve(Plugin::class));
        $this->assertInstanceOf(Config::class, resolve('config'));
        $this->assertSame(resolve('config'), resolve(Config::class));
        $this->assertSame([], config('core.dependencies'));
        $this->assertSame('fallback', config('core.missing', 'fallback'));
    }

    private function plugin(): Plugin
    {
        return Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs');
    }

    private function config(Plugin $plugin): Config
    {
        $config = $plugin->getContainer()->get('config');
        $this->assertInstanceOf(Config::class, $config);

        return $config;
    }

    private function expectTextDomainLoaded(int $times): void
    {
        WP_Mock::userFunction('plugin_basename', [
            'args' => [OWC_WOZ_PLUGIN_FILE],
            'return' => 'owc-woz/owc-woz.php',
        ]);
        WP_Mock::userFunction('load_plugin_textdomain', [
            'times' => $times,
            'args' => ['owc-woz', false, 'owc-woz/languages/'],
            'return' => true,
        ]);
    }
}
