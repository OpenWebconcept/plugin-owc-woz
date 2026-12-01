<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Foundation;

use OWC\Woz\Foundation\AdminNotice;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class AdminNoticeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES);
        WP_Mock::userFunction('esc_html', ['return' => $escape]);
        WP_Mock::userFunction('esc_attr', ['return' => $escape]);
        WP_Mock::userFunction('esc_url', ['return' => $escape]);
    }

    public function test_renders_escaped_notice_with_link(): void
    {
        $html = AdminNotice::render('warning', 'Let <op>', 'https://example.test/?a=1&b=2', 'Naar <instellingen>');

        $this->assertSame(
            '<div class="notice notice-warning"><p>Let &lt;op&gt; <a href="https://example.test/?a=1&amp;b=2">Naar &lt;instellingen&gt;</a></p></div>',
            $html
        );
    }

    public function test_unknown_type_becomes_info_and_link_is_optional(): void
    {
        $this->assertSame('<div class="notice notice-info"><p>Tekst</p></div>', AdminNotice::render('bogus', 'Tekst'));
    }
}
