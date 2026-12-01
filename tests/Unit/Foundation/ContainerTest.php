<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Foundation;

use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Http\ClientInterface;
use OWC\Woz\Identity\IdentityResolver;
use OWC\Woz\Services\WozObjectService;
use OWC\Woz\Tests\TestCase;
use Psr\Log\LoggerInterface;
use WP_Mock;

/**
 * Resolves the real config/container.php definitions.
 */
final class ContainerTest extends TestCase
{
    public function test_definitions_resolve(): void
    {
        WP_Mock::userFunction('get_option', ['return' => []]);

        $container = Plugin::getInstance(dirname(__DIR__, 3))->getContainer();

        $woz = $container->get(ClientInterface::class);
        $brk = $container->get('http.client.brk');

        $this->assertInstanceOf(ClientInterface::class, $woz);
        $this->assertInstanceOf(ClientInterface::class, $brk);
        $this->assertSame('WOZ', $woz->apiName());
        $this->assertSame('BRK', $brk->apiName());
        $this->assertInstanceOf(IdentityResolver::class, $container->get(IdentityResolver::class));
        $this->assertInstanceOf(LoggerInterface::class, $container->get(LoggerInterface::class));
        $this->assertInstanceOf(WozObjectService::class, $container->get(WozObjectService::class));
    }
}
