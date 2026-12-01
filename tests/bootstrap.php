<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap.
 */
require dirname(__DIR__) . '/vendor/autoload.php';

define('ABSPATH', __DIR__ . '/Stubs/wordpress/');
define('WP_PLUGIN_DIR', __DIR__ . '/Stubs/plugins');
define('HOUR_IN_SECONDS', 3600);

require __DIR__ . '/phpstan-bootstrap.php';
require __DIR__ . '/Stubs/GravityForms/gravityforms.php';
require __DIR__ . '/Stubs/WordPress/WP_Post.php';

foreach (glob(__DIR__ . '/Stubs/IdpUserData/*.php') ?: [] as $owcWozIdpStub) {
    require_once $owcWozIdpStub;
}

WP_Mock::setUsePatchwork(true);
WP_Mock::bootstrap();
