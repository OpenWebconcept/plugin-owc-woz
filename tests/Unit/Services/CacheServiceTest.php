<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Services;

use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Services\CacheService;
use OWC\Woz\Services\EncryptionService;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class CacheServiceTest extends TestCase
{
    private const KEY = 'abcdefghijklmnopqrstuvwxyz0123456789';

    public function test_key_is_keyed_hash_without_identity(): void
    {
        $cache = $this->cache();
        $key = $cache->key('bsn', '999999999');

        $this->assertSame(71, strlen($key));
        $this->assertStringStartsWith('owcwoz_', $key);
        $this->assertStringNotContainsString('999999999', $key);
        $this->assertSame($key, $cache->key('bsn', '999999999'));
        $this->assertNotSame($key, $cache->key('kvk', '999999999'));
    }

    public function test_set_and_get_round_trip(): void
    {
        $cache = $this->cache();
        $key = $cache->key('kvk', '12345678');
        $stored = null;

        WP_Mock::userFunction('set_transient', [
            'times' => 1,
            'args' => [$key, '*', 3600],
            'return' => function (string $name, string $value) use (&$stored): bool {
                $stored = $value;

                return true;
            },
        ]);

        $cache->set('kvk', '12345678', [['identificatie' => '800000000001']]);

        $this->assertIsString($stored);
        $this->assertStringNotContainsString('800000000001', $stored);

        WP_Mock::userFunction('get_transient', ['args' => [$key], 'return' => $stored]);

        $this->assertSame([['identificatie' => '800000000001']], $cache->get('kvk', '12345678'));
    }

    public function test_payload_copied_to_other_identity_is_rejected(): void
    {
        $encryption = new EncryptionService(self::KEY);
        $cache = new CacheService($encryption);
        $payload = $encryption->encrypt(['x'], $cache->key('kvk', '12345678'));
        $otherKey = $cache->key('kvk', '87654321');

        $this->useTestLogger();
        WP_Mock::userFunction('get_transient', ['args' => [$otherKey], 'return' => $payload]);
        WP_Mock::userFunction('delete_transient', ['times' => 1, 'args' => [$otherKey]]);

        $this->assertNull($cache->get('kvk', '87654321'));
    }

    public function test_disabled_without_valid_key(): void
    {
        $cache = new CacheService(new EncryptionService(str_repeat('k', 31)));

        WP_Mock::userFunction('get_transient', ['times' => 0]);
        WP_Mock::userFunction('set_transient', ['times' => 0]);

        $this->assertFalse($cache->isEnabled());
        $this->assertNull($cache->get('bsn', '999999999'));
        $cache->set('bsn', '999999999', []);
    }

    public function test_ttl_zero_disables_cache(): void
    {
        WP_Mock::onFilter('owcwoz::cache/ttl')->with(3600)->reply(0);
        WP_Mock::userFunction('set_transient', ['times' => 0]);

        $cache = $this->cache();
        $cache->set('bsn', '999999999', []);

        $this->assertFalse($cache->isEnabled());
    }

    public function test_miss_returns_null(): void
    {
        WP_Mock::userFunction('get_transient', ['return' => false]);

        $this->assertNull($this->cache()->get('bsn', '999999999'));
    }

    private function cache(): CacheService
    {
        return new CacheService(new EncryptionService(self::KEY));
    }

    private function useTestLogger(): TestHandler
    {
        $handler = new TestHandler();
        Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs')->getContainer()->set('logger', new Monolog('owcwoz', [$handler]));

        return $handler;
    }
}
