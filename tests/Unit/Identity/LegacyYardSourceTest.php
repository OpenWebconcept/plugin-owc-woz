<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Identity;

use OWC\Woz\Identity\Sources\LegacyYardSource;
use OWC\Woz\Tests\Stubs\Legacy\LegacyYardStub;
use OWC\Woz\Tests\TestCase;
use RuntimeException;

final class LegacyYardSourceTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 2) . '/Stubs/Legacy/yard-helpers.php';
    }

    protected function tearDown(): void
    {
        LegacyYardStub::reset();
        parent::tearDown();
    }

    public function test_reads_kvk_and_decrypted_bsn_from_legacy_sessions(): void
    {
        LegacyYardStub::$session = fn (): object => $this->session(['eherkenning' => ['kvk' => '69599084'], 'digid' => ['bsn' => 'encrypted']]);
        LegacyYardStub::$decrypt = static fn (string $value): string => 'encrypted' === $value ? '999993653' : '';

        $source = new LegacyYardSource();

        $this->assertSame('69599084', $source->kvk());
        $this->assertSame('999993653', $source->bsn());
    }

    public function test_throwing_session_gives_empty_strings(): void
    {
        LegacyYardStub::$session = static function (): never {
            throw new RuntimeException('no session');
        };

        $source = new LegacyYardSource();

        $this->assertSame('', $source->kvk());
        $this->assertSame('', $source->bsn());
    }

    public function test_throwing_decrypt_gives_empty_string(): void
    {
        LegacyYardStub::$session = fn (): object => $this->session(['digid' => ['bsn' => 'encrypted']]);
        LegacyYardStub::$decrypt = static function (): never {
            throw new RuntimeException('decrypt failed');
        };

        $this->assertSame('', (new LegacyYardSource())->bsn());
    }

    public function test_unexpected_session_shape_gives_empty_strings(): void
    {
        LegacyYardStub::$session = static fn (): string => 'not an object';

        $this->assertSame('', (new LegacyYardSource())->kvk());
    }

    /**
     * @param array<string, array<string, string>> $segments
     */
    private function session(array $segments): object
    {
        return new class($segments) {
            /**
             * @param array<string, array<string, string>> $segments
             */
            public function __construct(private array $segments)
            {
            }

            public function getSegment(string $name): object
            {
                $values = $this->segments[$name] ?? [];

                return new class($values) {
                    /**
                     * @param array<string, string> $values
                     */
                    public function __construct(private array $values)
                    {
                    }

                    public function get(string $key): ?string
                    {
                        return $this->values[$key] ?? null;
                    }
                };
            }
        };
    }
}
