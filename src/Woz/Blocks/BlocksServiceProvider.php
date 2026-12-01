<?php

declare(strict_types=1);

namespace OWC\Woz\Blocks;

use OWC\Woz\Blocks\WozObjectsTable\Block;
use OWC\Woz\Foundation\AdminNotice;
use function OWC\Woz\Foundation\Helpers\resolve;

use OWC\Woz\Foundation\ServiceProvider;

class BlocksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        add_action('init', [$this, 'registerBlocks']);
        add_action('template_redirect', [$this, 'preventPageCache']);
    }

    public function registerBlocks(): void
    {
        $path = $this->blockPath();

        if (! is_readable($path . '/block.json')) {
            add_action('admin_notices', [$this, 'missingBuildNotice']);

            return;
        }

        $blockType = register_block_type($path, [
            // Resolved lazily: the service is only built when the block is actually rendered.
            'render_callback' => static function (array $attributes = [], string $content = ''): string {
                $block = resolve(Block::class);

                return $block instanceof Block ? $block->render($attributes, $content) : '';
            },
        ]);

        if (false === $blockType) {
            return;
        }

        foreach ($blockType->editor_script_handles as $handle) {
            wp_set_script_translations($handle, 'owc-woz', OWC_WOZ_ROOT_PATH . '/languages');
        }
    }

    /**
     * Pages with this block show personal data and must never be stored in a page cache.
     */
    public function preventPageCache(): void
    {
        $post = is_singular() ? get_queried_object() : null;

        if (! $post instanceof \WP_Post || ! has_block(Block::NAME, $post)) {
            return;
        }

        nocache_headers();

        if (! defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
    }

    public function missingBuildNotice(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        echo AdminNotice::render('error', __('OWC WOZ: de blokbestanden ontbreken. Voer `npm ci && npm run build` uit in de pluginmap.', 'owc-woz'));
    }

    protected function blockPath(): string
    {
        return OWC_WOZ_ROOT_PATH . '/build/woz-objects-table';
    }
}
