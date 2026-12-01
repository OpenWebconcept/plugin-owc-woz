<?php

declare(strict_types=1);

namespace OWC\Woz\Prefill;

use OWC\Woz\Foundation\AdminNotice;
use function OWC\Woz\Foundation\Helpers\resolve;
use OWC\Woz\Foundation\ServiceProvider;
use OWC\Woz\GravityForms\GravityFormsAddon;

use OWC\Woz\GravityForms\GravityFormsSettings;

class PrefillServiceProvider extends ServiceProvider
{
    private const NOTICE_SCREENS = ['dashboard', 'plugins'];

    public function register(): void
    {
    }

    public function boot(): void
    {
        add_action('admin_notices', [$this, 'prefillUnavailableNotice']);
    }

    /**
     * Tells administrators that the DigiD route has no source: no BRK and no Prefill user model.
     */
    public function prefillUnavailableNotice(): void
    {
        if (! is_admin() || ! current_user_can('manage_options') || ! $this->onNoticeScreen()) {
            return;
        }

        $gateway = resolve(PrefillGateway::class);
        $reason = $gateway instanceof PrefillGateway ? $gateway->unavailableReason() : PrefillGateway::REASON_PLUGIN_MISSING;

        if (null === $reason || GravityFormsSettings::make()->isBrkConfigured() || ! apply_filters('owcwoz::notice/prefill-unavailable', true)) {
            return;
        }

        $message = PrefillGateway::REASON_USER_MODEL_DISABLED === $reason
            ? __('OWC WOZ: de DigiD-route is niet beschikbaar. Schakel de BRK-koppeling in, of schakel in Prefill Gravity Forms het Gebruikersmodel (UserModel) in.', 'owc-woz')
            : __('OWC WOZ: de DigiD-route is niet beschikbaar. Schakel de BRK-koppeling in, of activeer de plugin Prefill Gravity Forms en schakel het Gebruikersmodel (UserModel) in.', 'owc-woz');

        echo AdminNotice::render('warning', $message, GravityFormsAddon::settingsPageUrl(), __('Naar de instellingen', 'owc-woz'));
    }

    private function onNoticeScreen(): bool
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $id = null !== $screen ? $screen->id : '';

        if (in_array($id, self::NOTICE_SCREENS, true)) {
            return true;
        }

        $subview = isset($_GET['subview']) && is_string($_GET['subview']) ? sanitize_key(wp_unslash($_GET['subview'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification

        return str_contains($id, 'gf_settings') && GravityFormsAddon::SLUG === $subview;
    }
}
