<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Foundation;

use OWC\Woz\Tests\TestCase;

final class VersionTest extends TestCase
{
    public function test_plugin_header_version_matches_constant(): void
    {
        $contents = (string) file_get_contents(dirname(__DIR__, 3) . '/owc-woz.php');

        $this->assertSame(1, preg_match('/^\s*\*\s*Version:\s*(\S+)/m', $contents, $header));
        $this->assertSame(1, preg_match("/define\('OWC_WOZ_VERSION', '([^']+)'\);/", $contents, $constant));

        $this->assertSame($header[1], $constant[1]);
        $this->assertSame($header[1], OWC_WOZ_VERSION);
    }
}
