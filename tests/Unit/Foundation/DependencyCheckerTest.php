<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Foundation;

use OWC\Woz\Foundation\DependencyChecker;
use OWC\Woz\Tests\TestCase;
use WP_Mock;
use WP_Mock\Functions;

final class DependencyCheckerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        WP_Mock::userFunction('esc_html', [
            'return' => static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES),
        ]);
    }

    public function test_installed_dependencies_pass(): void
    {
        WP_Mock::userFunction('is_plugin_active', ['args' => ['gravityforms/gravityforms.php'], 'return' => true]);

        $checker = new DependencyChecker($this->dependencies('>=2.7'));

        $this->assertFalse($checker->failed());
    }

    public function test_too_old_plugin_version_fails_with_escaped_notice(): void
    {
        WP_Mock::userFunction('is_plugin_active', ['return' => true]);

        $checker = new DependencyChecker($this->dependencies('>=3.0'));

        $this->assertTrue($checker->failed());

        $notice = $checker->renderNotice();
        $this->assertStringContainsString('Gravity Forms', $notice);
        $this->assertStringContainsString('Minimale versie: 3.0', $notice);
        $this->assertStringContainsString('notice-error', $notice);
    }

    public function test_version_without_operator_means_minimum(): void
    {
        WP_Mock::userFunction('is_plugin_active', ['return' => true]);

        $this->assertFalse((new DependencyChecker($this->dependencies('2.9.0')))->failed());
        $this->assertTrue((new DependencyChecker($this->dependencies('2.9.1')))->failed());
    }

    public function test_inactive_plugin_fails(): void
    {
        WP_Mock::userFunction('is_plugin_active', ['return' => false]);

        $checker = new DependencyChecker($this->dependencies('>=2.7'));

        $this->assertTrue($checker->failed());
        $this->assertStringContainsString('Niet actief', $checker->renderNotice());
    }

    public function test_missing_class_fails(): void
    {
        $checker = new DependencyChecker([
            ['type' => 'class', 'label' => '<b>IdP</b>', 'name' => 'OWC\Missing\Session'],
        ]);

        $this->assertTrue($checker->failed());

        $notice = $checker->renderNotice();
        $this->assertStringContainsString('Klasse OWC\Missing\Session bestaat niet', $notice);
        $this->assertStringContainsString('&lt;b&gt;IdP&lt;/b&gt;', $notice);
        $this->assertStringNotContainsString('<b>IdP</b>', $notice);
    }

    public function test_notify_registers_admin_notice(): void
    {
        WP_Mock::expectActionAdded('admin_notices', Functions::type('callable'));

        (new DependencyChecker([]))->notify();

        $this->addToAssertionCount(1); // The expectation is verified by WP_Mock::tearDown().
    }

    /**
     * @return list<array<string, string>>
     */
    private function dependencies(string $version): array
    {
        return [
            [
                'type' => 'plugin',
                'label' => 'Gravity Forms',
                'version' => $version,
                'file' => 'gravityforms/gravityforms.php',
            ],
            ['type' => 'class', 'label' => 'IdP userdata (DigiD)', 'name' => 'OWC\IdpUserData\DigiDSession'],
            ['type' => 'class', 'label' => 'IdP userdata (eHerkenning)', 'name' => 'OWC\IdpUserData\eHerkenningSession'],
        ];
    }
}
