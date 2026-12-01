<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Services;

use OWC\Woz\Exceptions\EncryptionException;
use OWC\Woz\Services\EncryptionService;
use OWC\Woz\Tests\TestCase;

final class EncryptionServiceTest extends TestCase
{
    private const KEY = 'abcdefghijklmnopqrstuvwxyz0123456789';

    public function test_round_trip_with_random_iv(): void
    {
        $service = new EncryptionService(self::KEY);

        $first = $service->encrypt(['a' => 1]);
        $second = $service->encrypt(['a' => 1]);

        $this->assertSame(['a' => 1], $service->decrypt($first));
        $this->assertNotSame($first, $second);
    }

    public function test_wrong_key_fails(): void
    {
        $payload = (new EncryptionService(self::KEY))->encrypt(['a' => 1]);

        $this->expectException(EncryptionException::class);

        (new EncryptionService(strrev(self::KEY)))->decrypt($payload);
    }

    public function test_other_aad_fails(): void
    {
        $service = new EncryptionService(self::KEY);
        $payload = $service->encrypt(['a' => 1], 'owcwoz_a');

        $this->expectException(EncryptionException::class);

        $service->decrypt($payload, 'owcwoz_b');
    }

    /**
     * @dataProvider invalidPayloadProvider
     */
    public function test_invalid_payload_fails(string $payload): void
    {
        $this->expectException(EncryptionException::class);

        (new EncryptionService(self::KEY))->decrypt($payload);
    }

    public static function invalidPayloadProvider(): array
    {
        return [
            'not base64' => ['%%%'],
            'too short' => [base64_encode('short')],
            'tampered' => [base64_encode(str_repeat('x', 60))],
        ];
    }

    public function test_short_key_is_not_configured(): void
    {
        $service = new EncryptionService(str_repeat('k', 31));

        $this->assertFalse($service->isConfigured());
        $this->expectException(EncryptionException::class);

        $service->encrypt(['a' => 1]);
    }

    public function test_missing_constant_is_not_configured(): void
    {
        $this->assertFalse((new EncryptionService())->isConfigured());
    }
}
