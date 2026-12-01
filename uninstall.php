<?php

declare(strict_types=1);

/**
 * Removes the plugin settings when the plugin is deleted.
 */
if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Same value as OWC\Woz\GravityForms\GravityFormsSettings::OPTION_NAME; the autoloader is not loaded during uninstall.
delete_option('gravityformsaddon_owc-woz_settings');
