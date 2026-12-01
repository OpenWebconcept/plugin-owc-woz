<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Blocks;

use OWC\Woz\Blocks\BlocksServiceProvider;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Tests\TestCase;
use WP_Mock;
use WP_Mock\Functions;
use WP_Post;

final class BlocksServiceProviderTest extends TestCase
{
    public function test_register_hooks(): void
    {
        $provider = $this->provider();
        WP_Mock::expectActionAdded('init', [$provider, 'registerBlocks']);
        WP_Mock::expectActionAdded('template_redirect', [$provider, 'preventPageCache']);

        $provider->register();

        $this->addToAssertionCount(1);
    }

    public function test_registers_block_from_build_directory(): void
    {
        $provider = $this->provider(dirname(__DIR__, 3) . '/resources/js/blocks/woz-objects-table');
        WP_Mock::userFunction('register_block_type', [
            'times' => 1,
            'args' => [dirname(__DIR__, 3) . '/resources/js/blocks/woz-objects-table', Functions::type('array')],
            'return' => (object) ['editor_script_handles' => ['owc-woz-woz-objects-table-editor-script']],
        ]);
        WP_Mock::userFunction('wp_set_script_translations', [
            'times' => 1,
            'args' => ['owc-woz-woz-objects-table-editor-script', 'owc-woz', OWC_WOZ_ROOT_PATH . '/languages'],
        ]);

        $provider->registerBlocks();

        $this->addToAssertionCount(1);
    }

    public function test_missing_build_shows_notice_instead_of_fatal(): void
    {
        $provider = $this->provider('/does/not/exist');
        WP_Mock::userFunction('register_block_type', ['times' => 0]);
        WP_Mock::expectActionAdded('admin_notices', [$provider, 'missingBuildNotice']);

        $provider->registerBlocks();

        $this->addToAssertionCount(1);
    }

    public function test_page_with_block_is_not_cached(): void
    {
        $post = new WP_Post();
        WP_Mock::userFunction('is_singular', ['return' => true]);
        WP_Mock::userFunction('get_queried_object', ['return' => $post]);
        WP_Mock::userFunction('has_block', ['args' => ['owc-woz/woz-objects-table', $post], 'return' => true]);
        WP_Mock::userFunction('nocache_headers', ['times' => 1]);

        $this->provider()->preventPageCache();

        $this->assertTrue(defined('DONOTCACHEPAGE'));
    }

    public function test_page_without_block_is_cacheable(): void
    {
        WP_Mock::userFunction('is_singular', ['return' => true]);
        WP_Mock::userFunction('get_queried_object', ['return' => new WP_Post()]);
        WP_Mock::userFunction('has_block', ['return' => false]);
        WP_Mock::userFunction('nocache_headers', ['times' => 0]);

        $this->provider()->preventPageCache();

        $this->addToAssertionCount(1);
    }

    private function provider(?string $blockPath = null): BlocksServiceProvider
    {
        $plugin = Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs');

        if (null === $blockPath) {
            return new BlocksServiceProvider($plugin);
        }

        return new class($plugin, $blockPath) extends BlocksServiceProvider {
            public function __construct(Plugin $plugin, private string $path)
            {
                parent::__construct($plugin);
            }

            protected function blockPath(): string
            {
                return $this->path;
            }
        };
    }
}
