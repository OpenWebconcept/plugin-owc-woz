<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Identity;

use OWC\Woz\Identity\Identity;
use OWC\Woz\Identity\IdentityResolver;
use OWC\Woz\Identity\Sources\IdentitySourceInterface;
use OWC\Woz\Tests\TestCase;
use RuntimeException;
use WP_Mock;

final class IdentityResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->clearEnvironment();
    }

    protected function tearDown(): void
    {
        $this->clearEnvironment();
        parent::tearDown();
    }

    public function test_eherkenning_takes_precedence_over_digid(): void
    {
        $identity = $this->resolver([$this->source('', '999993653'), $this->source('69599084', '')])->resolve();

        $this->assertNotNull($identity);
        $this->assertTrue($identity->isKvk());
        $this->assertSame('69599084', $identity->value());
    }

    public function test_only_digid(): void
    {
        $identity = $this->resolver([$this->source('', '999993653')])->resolve();

        $this->assertNotNull($identity);
        $this->assertSame('bsn', $identity->type());
        $this->assertSame('999993653', $identity->value());
    }

    public function test_no_session(): void
    {
        $resolver = $this->resolver([$this->source('', '')]);

        $this->assertNull($resolver->resolve());
        $this->assertFalse($resolver->isLoggedIn());
    }

    public function test_short_bsn_is_left_padded(): void
    {
        $this->assertSame('012345678', $this->resolver([$this->source('', '12345678')])->resolve()?->value());
    }

    /**
     * @dataProvider invalidBsnProvider
     */
    public function test_invalid_bsn_without_other_source_gives_null(string $bsn): void
    {
        $this->assertNull($this->resolver([$this->source('', $bsn)])->resolve());
    }

    public static function invalidBsnProvider(): array
    {
        return [
            'too long' => ['1234567890'],
            'letters' => ['12a456789'],
        ];
    }

    public function test_invalid_kvk_is_skipped_for_bsn(): void
    {
        $identity = $this->resolver([$this->source('1234567', '999993653')])->resolve();

        $this->assertSame('bsn', $identity?->type());
    }

    public function test_fake_kvk_in_local_environment(): void
    {
        $_ENV['OWC_WOZ_FAKE_KVK'] = '69599084';

        $identity = $this->resolver([$this->source('', '999993653')], 'local')->resolve();

        $this->assertSame('kvk', $identity?->type());
        $this->assertSame('69599084', $identity?->value());
    }

    public function test_fake_bsn_via_getenv_in_development_environment(): void
    {
        putenv('OWC_WOZ_FAKE_BSN=999993653');

        $this->assertSame('999993653', $this->resolver([], 'development')->resolve()?->value());
    }

    public function test_fake_is_ignored_in_production(): void
    {
        $_ENV['OWC_WOZ_FAKE_KVK'] = '69599084';

        $this->assertSame('bsn', $this->resolver([$this->source('', '999993653')])->resolve()?->type());
    }

    public function test_fake_is_ignored_in_staging(): void
    {
        $_ENV['OWC_WOZ_FAKE_KVK'] = '69599084';
        $_ENV['OWC_WOZ_FAKE_BSN'] = '999990019';

        $this->assertNull($this->resolver([], 'staging')->resolve());
    }

    public function test_invalid_fake_is_ignored(): void
    {
        $_ENV['OWC_WOZ_FAKE_KVK'] = 'abc';

        $this->assertSame('bsn', $this->resolver([$this->source('', '999993653')], 'local')->resolve()?->type());
    }

    public function test_filter_can_replace_result(): void
    {
        $replacement = Identity::kvk('12345678');
        WP_Mock::onFilter('owcwoz::identity/resolved')->with(null)->reply($replacement);

        $this->assertSame($replacement, $this->resolver([$this->source('', '')])->resolve());
    }

    public function test_non_identity_filter_result_is_ignored(): void
    {
        WP_Mock::onFilter('owcwoz::identity/resolved')->with(null)->reply('bogus');

        $this->assertNull($this->resolver([$this->source('', '')])->resolve());
    }

    public function test_sources_are_queried_once(): void
    {
        $source = new class() implements IdentitySourceInterface {
            public int $calls = 0;

            public function kvk(): string
            {
                $this->calls++;

                return '';
            }

            public function bsn(): string
            {
                return '999993653';
            }
        };

        $resolver = $this->resolver([$source]);
        $resolver->resolve();
        $resolver->resolve();
        $resolver->isLoggedIn();

        $this->assertSame(1, $source->calls);
    }

    public function test_exceptions_of_custom_sources_propagate(): void
    {
        $throwing = new class() implements IdentitySourceInterface {
            public function kvk(): string
            {
                throw new RuntimeException('session failure');
            }

            public function bsn(): string
            {
                return '';
            }
        };

        $this->expectException(RuntimeException::class);

        $this->resolver([$throwing])->resolve();
    }

    /**
     * @param list<IdentitySourceInterface> $sources
     */
    private function resolver(array $sources, string $environment = 'production'): IdentityResolver
    {
        WP_Mock::userFunction('wp_get_environment_type', ['return' => $environment]);

        return new IdentityResolver($sources);
    }

    private function source(string $kvk, string $bsn): IdentitySourceInterface
    {
        return new class($kvk, $bsn) implements IdentitySourceInterface {
            public function __construct(private string $kvkValue, private string $bsnValue)
            {
            }

            public function kvk(): string
            {
                return $this->kvkValue;
            }

            public function bsn(): string
            {
                return $this->bsnValue;
            }
        };
    }

    private function clearEnvironment(): void
    {
        unset($_ENV['OWC_WOZ_FAKE_KVK'], $_ENV['OWC_WOZ_FAKE_BSN']);
        putenv('OWC_WOZ_FAKE_KVK');
        putenv('OWC_WOZ_FAKE_BSN');
    }
}
