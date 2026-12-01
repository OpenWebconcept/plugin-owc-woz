<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Identity;

use InvalidArgumentException;
use OWC\Woz\Identity\Identity;
use OWC\Woz\Tests\TestCase;

final class IdentityTest extends TestCase
{
    public function test_kvk_identity(): void
    {
        $identity = Identity::kvk('69599084');

        $this->assertSame('kvk', $identity->type());
        $this->assertSame('69599084', $identity->value());
        $this->assertTrue($identity->isKvk());
        $this->assertFalse($identity->isBsn());
    }

    public function test_bsn_identity(): void
    {
        $identity = Identity::bsn('999993653');

        $this->assertSame('bsn', $identity->type());
        $this->assertTrue($identity->isBsn());
    }

    /**
     * @dataProvider invalidProvider
     */
    public function test_invalid_values_throw(string $method, string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Identity::{$method}($value);
    }

    public static function invalidProvider(): array
    {
        return [
            'bsn 8 digits' => ['bsn', '12345678'],
            'bsn 10 digits' => ['bsn', '1234567890'],
            'bsn letters' => ['bsn', '12a456789'],
            'kvk 7 digits' => ['kvk', '1234567'],
            'kvk letters' => ['kvk', '1234567a'],
        ];
    }

    public function test_debug_output_does_not_contain_the_value(): void
    {
        $identity = Identity::bsn('999993653');

        $this->assertStringNotContainsString('999993653', print_r($identity, true));

        ob_start();
        var_dump($identity);
        $dump = (string) ob_get_clean();

        $this->assertStringNotContainsString('999993653', $dump);
        $this->assertStringContainsString('[redacted]', $dump);
    }

    public function test_exception_message_does_not_contain_the_value(): void
    {
        try {
            Identity::bsn('99999365');
            $this->fail('Expected exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringNotContainsString('99999365', $e->getMessage());
        }
    }
}
