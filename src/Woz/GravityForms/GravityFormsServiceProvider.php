<?php

declare(strict_types=1);

namespace OWC\Woz\GravityForms;

use GFAddOn;
use GFForms;
use OWC\Woz\Foundation\AdminNotice;
use OWC\Woz\Foundation\ServiceProvider;

class GravityFormsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->addonFrameworkAvailable()) {
            GFForms::include_addon_framework();
            GFAddOn::register(GravityFormsAddon::class);
            GravityFormsAddon::get_instance();
        }

        add_action('admin_notices', [$this, 'caCertificateNotice']);
    }

    /**
     * Warns administrators that the server certificate of iConnect is not verified without a CA certificate.
     */
    public function caCertificateNotice(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $settings = GravityFormsSettings::make();

        if (! $settings->isConfigured() || $settings->hasCaCertificate()) {
            return;
        }

        echo AdminNotice::render(
            'warning',
            __('OWC WOZ: er is geen CA-certificaat ingesteld. Het servercertificaat van de WOZ- en BRK-API wordt niet geverifieerd.', 'owc-woz'),
            GravityFormsAddon::settingsPageUrl(),
            __('Naar de instellingen', 'owc-woz')
        );
    }

    protected function addonFrameworkAvailable(): bool
    {
        return class_exists('GFForms') && class_exists('GFAddOn') && method_exists('GFForms', 'include_addon_framework');
    }
}
