<?php

declare(strict_types=1);

namespace OWC\Woz\GravityForms;

use GFAddOn;

/**
 * Settings tab "OWC WOZ" under Forms > Settings.
 */
class GravityFormsAddon extends GFAddOn
{
    public const SLUG = 'owc-woz';

    /** @var string */
    protected $_slug = self::SLUG;

    /** @var string */
    protected $_version = OWC_WOZ_VERSION;

    /** @var string */
    protected $_min_gravityforms_version = '2.7';

    /** @var string */
    protected $_path = 'owc-woz/owc-woz.php';

    /** @var string */
    protected $_full_path = __FILE__;

    /** @var string */
    protected $_title = 'OWC WOZ';

    /** @var string */
    protected $_short_title = 'OWC WOZ';

    /** @var string */
    protected $_capabilities_settings_page = 'manage_options';

    private static ?self $instance = null;

    public static function get_instance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function settingsPageUrl(): string
    {
        return admin_url('admin.php?page=gf_settings&subview=' . self::SLUG);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function plugin_settings_fields(): array
    {
        $prefix = GravityFormsSettings::PREFIX;
        $locator = new CertificateLocator(GravityFormsSettings::make()->certificatesRootPath());
        $publicCertificates = CertificateLocator::choices($locator->publicCertificates());

        return [
            [
                'title' => esc_html__('Algemeen', 'owc-woz'),
                'fields' => [
                    [
                        'label' => esc_html__('Verzoeken uitschakelen', 'owc-woz'),
                        'description' => esc_html__('Schakel alle uitgaande verzoeken naar de WOZ- en BRK-API uit, bijvoorbeeld als tijdelijke onderhoudsmodus bij een storing. Bezoekers zien dan dat de WOZ-gegevens niet beschikbaar zijn.', 'owc-woz'),
                        'type' => 'toggle',
                        'name' => "{$prefix}disable-requests",
                        'default_value' => false,
                    ],
                    [
                        'label' => esc_html__('Basis-URL WOZ-API', 'owc-woz'),
                        'type' => 'text',
                        'class' => 'large',
                        'name' => "{$prefix}base-url",
                        'required' => true,
                        'placeholder' => 'https://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1',
                        'validation_callback' => [$this, 'validateBaseUrl'],
                    ],
                    [
                        'label' => esc_html__('API-key WOZ-API', 'owc-woz'),
                        'type' => 'text',
                        'input_type' => 'password',
                        'class' => 'medium',
                        'name' => "{$prefix}api-key",
                        'required' => true,
                    ],
                    [
                        'label' => esc_html__('OIN-nummer', 'owc-woz'),
                        'tooltip' => esc_html__('Het OIN van de gemeente (20 cijfers). Wordt meegestuurd als x-origin-oin naar de WOZ- en de BRK-API.', 'owc-woz'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}oin-number",
                        'required' => true,
                        'validation_callback' => [$this, 'validateOin'],
                    ],
                ],
            ],
            [
                'title' => esc_html__('BRK (kadastrale zaken)', 'owc-woz'),
                'fields' => [
                    [
                        'label' => esc_html__('BRK gebruiken', 'owc-woz'),
                        'description' => esc_html__('Zoek bij DigiD ook WOZ-objecten via de kadastrale zaken van de burger (BRK Bevragen v2).', 'owc-woz'),
                        'type' => 'toggle',
                        'name' => "{$prefix}brk-enabled",
                        'default_value' => false,
                    ],
                    [
                        'label' => esc_html__('Basis-URL BRK-API', 'owc-woz'),
                        'type' => 'text',
                        'class' => 'large',
                        'name' => "{$prefix}brk-base-url",
                        'placeholder' => 'https://lab.api.mijniconnect.nl/iconnect/apihcbrk/v2',
                        'validation_callback' => [$this, 'validateBrkBaseUrl'],
                        'dependency' => $this->brkDependency(),
                    ],
                    [
                        'label' => esc_html__('API-key BRK-API', 'owc-woz'),
                        'type' => 'text',
                        'input_type' => 'password',
                        'class' => 'medium',
                        'name' => "{$prefix}brk-api-key",
                        'validation_callback' => [$this, 'validateBrkApiKey'],
                        'dependency' => $this->brkDependency(),
                    ],
                ],
            ],
            [
                'title' => esc_html__('Logging', 'owc-woz'),
                'fields' => [
                    [
                        'label' => esc_html__('Logging inschakelen', 'owc-woz'),
                        'description' => esc_html__('Logt fouten en API-statussen, alleen als WP_DEBUG aan staat. Er worden geen persoonsgegevens gelogd.', 'owc-woz'),
                        'type' => 'toggle',
                        'name' => "{$prefix}logging-enabled",
                        'default_value' => false,
                    ],
                ],
            ],
            [
                'title' => esc_html__('Certificaten', 'owc-woz'),
                'fields' => [
                    [
                        'label' => esc_html__('Hoofdlocatie certificaten', 'owc-woz'),
                        'tooltip' => esc_html__('Map met de certificaten, bij voorkeur buiten de webroot. Op een multisite staan de certificaten in een submap per site-ID.', 'owc-woz'),
                        'type' => 'text',
                        'class' => 'large',
                        'name' => "{$prefix}location-root-path-certificates",
                        'default_value' => $locator->rootPath(),
                    ],
                    [
                        'label' => esc_html__('Publiek certificaat', 'owc-woz'),
                        'tooltip' => esc_html__('Het certificaat waarmee deze website zich identificeert bij iConnect (mTLS).', 'owc-woz'),
                        'type' => 'select',
                        'name' => "{$prefix}public-certificate",
                        'choices' => $publicCertificates,
                    ],
                    [
                        'label' => esc_html__('Privésleutel', 'owc-woz'),
                        'tooltip' => esc_html__('De privésleutel die bij het publieke certificaat hoort.', 'owc-woz'),
                        'type' => 'select',
                        'name' => "{$prefix}private-certificate",
                        'choices' => CertificateLocator::choices($locator->privateKeys()),
                    ],
                    [
                        'label' => esc_html__('CA-certificaat', 'owc-woz'),
                        'tooltip' => esc_html__('Het CA-certificaat waarmee het servercertificaat van iConnect wordt gecontroleerd. Zonder CA-certificaat vindt geen peer- en hostverificatie plaats.', 'owc-woz'),
                        'type' => 'select',
                        'name' => "{$prefix}ca-certificate",
                        'choices' => $publicCertificates,
                    ],
                    [
                        'label' => esc_html__('Wachtwoord privésleutel', 'owc-woz'),
                        'tooltip' => esc_html__('Laat leeg als de privésleutel niet met een wachtwoord is beveiligd.', 'owc-woz'),
                        'type' => 'text',
                        'input_type' => 'password',
                        'class' => 'medium',
                        'name' => "{$prefix}passphrase",
                        'sanitize_callback' => false,
                    ],
                ],
            ],
        ];
    }

    /**
     * @param object $field Gravity Forms settings field.
     * @param mixed $value
     */
    public function validateBaseUrl($field, $value): void
    {
        if (! self::isHttpsUrl($value)) {
            $this->setError($field, __('Vul een volledige URL in die begint met https://.', 'owc-woz'));
        }
    }

    /**
     * @param object $field
     * @param mixed $value
     */
    public function validateBrkBaseUrl($field, $value): void
    {
        $empty = ! is_string($value) || '' === trim($value);

        if ($empty && ! $this->brkEnabledInPost()) {
            return;
        }

        $this->validateBaseUrl($field, $value);
    }

    /**
     * @param object $field
     * @param mixed $value
     */
    public function validateBrkApiKey($field, $value): void
    {
        if ($this->brkEnabledInPost() && (! is_string($value) || '' === trim($value))) {
            $this->setError($field, __('Vul de API-key van de BRK-API in, of schakel BRK uit.', 'owc-woz'));
        }
    }

    /**
     * @param object $field
     * @param mixed $value
     */
    public function validateOin($field, $value): void
    {
        if (! is_string($value) || 1 !== preg_match('/^\d{20}$/', trim($value))) {
            $this->setError($field, __('Een OIN bestaat uit precies 20 cijfers.', 'owc-woz'));
        }
    }

    /**
     * Whether "BRK gebruiken" is switched on in the settings being saved.
     */
    protected function brkEnabledInPost(): bool
    {
        $posted = method_exists($this, 'get_posted_settings') ? $this->get_posted_settings() : [];
        $value = is_array($posted) ? ($posted[GravityFormsSettings::PREFIX . 'brk-enabled'] ?? null) : null;

        if (null === $value) {
            // Settings API (Gravity Forms 2.5+) posts fields as _gform_setting_{name}.
            $value = $_POST['_gform_setting_' . GravityFormsSettings::PREFIX . 'brk-enabled'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification
        }

        return true === $value || '1' === $value;
    }

    private static function isHttpsUrl(mixed $value): bool
    {
        if (! is_string($value) || '' === trim($value)) {
            return false;
        }

        $value = trim($value);

        return false !== filter_var($value, FILTER_VALIDATE_URL)
            && 'https' === strtolower((string) parse_url($value, PHP_URL_SCHEME))
            && '' !== (string) parse_url($value, PHP_URL_HOST);
    }

    private function setError(object $field, string $message): void
    {
        if (method_exists($field, 'set_error')) {
            $field->set_error($message);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function brkDependency(): array
    {
        return [
            'live' => true,
            'fields' => [
                ['field' => GravityFormsSettings::PREFIX . 'brk-enabled', 'values' => [true, '1']],
            ],
        ];
    }
}
