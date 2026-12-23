<?php

declare(strict_types=1);

/**
 * Plugin Name:       OWC WOZ
 * Plugin URI:        https://www.openwebconcept.nl/
 * Description:       Toont de WOZ-gegevens van de ingelogde gebruiker (DigiD of eHerkenning) via de Haal Centraal WOZ-API van iConnect.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  gravityforms
 * Author:            Yard | Digital Agency
 * Author URI:        https://www.yard.nl/
 * License:           EUPL-1.2
 * License URI:       https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * Text Domain:       owc-woz
 * Domain Path:       /languages
 */

/**
 * If this file is called directly, abort.
 */
if (! defined('WPINC')) {
    die;
}

define('OWC_WOZ_VERSION', '0.1.0');
define('OWC_WOZ_PLUGIN_NAME', 'OWC WOZ');
define('OWC_WOZ_PLUGIN_SLUG', 'owc-woz');
define('OWC_WOZ_TEXT_DOMAIN', 'owc-woz');
define('OWC_WOZ_ROOT_PATH', __DIR__);
define('OWC_WOZ_PLUGIN_FILE', __FILE__);
define('OWC_WOZ_LOGGER_DEFAULT_MAX_FILES', 7);

/**
 * Not all members of the OpenWebconcept use Composer in the root of their project.
 * In that case a `composer install` inside this plugin directory is required and its autoloader is loaded here.
 */
$owcWozComposerAutoload = __DIR__ . '/vendor/autoload.php';

if (file_exists($owcWozComposerAutoload)) {
    require_once $owcWozComposerAutoload;
} else {
    require_once __DIR__ . '/autoloader.php';
    new \OWC\Woz\Autoloader();
}

/**
 * Begin execution of the plugin.
 *
 * The plugins_loaded hook fires once all active plugins are loaded and precedes after_setup_theme,
 * so providers can rely on other plugins (Gravity Forms, IdP plugins) being available.
 */
add_action('plugins_loaded', function (): void {
    $plugin = \OWC\Woz\Foundation\Plugin::getInstance(__DIR__);

    add_action('after_setup_theme', function () use ($plugin): void {
        $plugin->boot();
    });
}, 10);
