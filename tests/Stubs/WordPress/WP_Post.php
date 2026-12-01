<?php

declare(strict_types=1);

if (! class_exists('WP_Post')) {
    /**
     * Minimal WP_Post stub for unit tests.
     */
    final class WP_Post
    {
        public int $ID = 0;
        public string $post_content = '';
    }
}
