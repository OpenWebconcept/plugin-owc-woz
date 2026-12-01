<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\GravityForms;

use OWC\Woz\GravityForms\CertificateLocator;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class CertificateLocatorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = (string) realpath(dirname(__DIR__, 2) . '/Fixtures/certificates');
    }

    public function test_finds_public_certificates_and_private_keys(): void
    {
        WP_Mock::userFunction('is_multisite', ['return' => false]);
        $locator = new CertificateLocator($this->root);

        $this->assertSame([$this->root . '/a.crt', $this->root . '/b.cer'], $locator->publicCertificates());
        $this->assertSame([$this->root . '/c.key'], $locator->privateKeys());
    }

    public function test_multisite_uses_site_subdirectory(): void
    {
        WP_Mock::userFunction('is_multisite', ['return' => true]);
        WP_Mock::userFunction('get_current_blog_id', ['return' => 3]);

        $locator = new CertificateLocator($this->root);

        $this->assertSame($this->root . '/3', $locator->location());
        $this->assertSame([$this->root . '/3/site.crt'], $locator->publicCertificates());
    }

    public function test_root_outside_project_falls_back_to_storage(): void
    {
        $fallback = rtrim(ABSPATH, '/') . '/../../storage/certificates';

        $this->assertSame($fallback, (new CertificateLocator(sys_get_temp_dir()))->rootPath());
        $this->assertSame($fallback, (new CertificateLocator(''))->rootPath());
        $this->assertSame($fallback, (new CertificateLocator('/does/not/exist'))->rootPath());
    }

    public function test_choices_start_with_no_certificate(): void
    {
        $this->assertSame([
            ['label' => 'Geen certificaat geselecteerd', 'value' => 'no-certificate'],
            ['label' => 'a.crt', 'value' => '/x/a.crt'],
        ], CertificateLocator::choices(['/x/a.crt']));
    }
}
