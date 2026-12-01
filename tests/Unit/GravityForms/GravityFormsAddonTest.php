<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\GravityForms;

use OWC\Woz\GravityForms\GravityFormsAddon;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class GravityFormsAddonTest extends TestCase
{
    public function test_settings_fields(): void
    {
        WP_Mock::userFunction('get_option', ['return' => []]);
        WP_Mock::userFunction('is_multisite', ['return' => false]);

        $fields = [];

        foreach ((new GravityFormsAddon())->plugin_settings_fields() as $section) {
            foreach ($section['fields'] as $field) {
                $fields[$field['name']] = $field;
            }
        }

        $this->assertSame([
            'owc-woz-disable-requests',
            'owc-woz-base-url',
            'owc-woz-api-key',
            'owc-woz-oin-number',
            'owc-woz-brk-enabled',
            'owc-woz-brk-base-url',
            'owc-woz-brk-api-key',
            'owc-woz-logging-enabled',
            'owc-woz-location-root-path-certificates',
            'owc-woz-public-certificate',
            'owc-woz-private-certificate',
            'owc-woz-ca-certificate',
            'owc-woz-passphrase',
        ], array_keys($fields));

        foreach (['owc-woz-api-key', 'owc-woz-brk-api-key', 'owc-woz-passphrase'] as $secret) {
            $this->assertSame('password', $fields[$secret]['input_type'], $secret);
        }

        $this->assertFalse($fields['owc-woz-passphrase']['sanitize_callback']);
        $this->assertSame('no-certificate', $fields['owc-woz-ca-certificate']['choices'][0]['value']);
    }

    /**
     * @dataProvider baseUrlProvider
     */
    public function test_validate_base_url(string $value, bool $valid): void
    {
        $field = $this->field();
        (new GravityFormsAddon())->validateBaseUrl($field, $value);

        $this->assertSame($valid, [] === $field->errors);
    }

    public static function baseUrlProvider(): array
    {
        return [
            'https' => ['https://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1', true],
            'http' => ['http://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1', false],
            'ftp' => ['ftp://lab.api.mijniconnect.nl', false],
            'no url' => ['not a url', false],
            'empty' => ['', false],
        ];
    }

    /**
     * @dataProvider oinProvider
     */
    public function test_validate_oin(string $value, bool $valid): void
    {
        $field = $this->field();
        (new GravityFormsAddon())->validateOin($field, $value);

        $this->assertSame($valid, [] === $field->errors);
    }

    public static function oinProvider(): array
    {
        return [
            '20 digits' => ['00000001234567890000', true],
            '19 digits' => ['0000000123456789000', false],
            'letters' => ['0000000123456789000a', false],
        ];
    }

    public function test_brk_fields_are_only_required_when_brk_is_enabled(): void
    {
        $disabled = $this->addon(false);
        $enabled = $this->addon(true);

        $field = $this->field();
        $disabled->validateBrkBaseUrl($field, '');
        $disabled->validateBrkApiKey($field, '');
        $this->assertSame([], $field->errors);

        $field = $this->field();
        $enabled->validateBrkBaseUrl($field, '');
        $enabled->validateBrkApiKey($field, '');
        $this->assertCount(2, $field->errors);

        $field = $this->field();
        $disabled->validateBrkBaseUrl($field, 'http://insecure.test');
        $this->assertCount(1, $field->errors);
    }

    public function test_settings_page_url(): void
    {
        WP_Mock::userFunction('admin_url', [
            'args' => ['admin.php?page=gf_settings&subview=owc-woz'],
            'return' => 'https://example.test/wp-admin/admin.php?page=gf_settings&subview=owc-woz',
        ]);

        $this->assertSame('https://example.test/wp-admin/admin.php?page=gf_settings&subview=owc-woz', GravityFormsAddon::settingsPageUrl());
    }

    private function addon(bool $brkEnabled): GravityFormsAddon
    {
        return new class($brkEnabled) extends GravityFormsAddon {
            public function __construct(private bool $brkEnabled)
            {
            }

            protected function brkEnabledInPost(): bool
            {
                return $this->brkEnabled;
            }
        };
    }

    private function field(): object
    {
        return new class() {
            /** @var list<string> */
            public array $errors = [];

            public function set_error(string $message): void
            {
                $this->errors[] = $message;
            }
        };
    }
}
