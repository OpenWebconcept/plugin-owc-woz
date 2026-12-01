<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Http\Endpoints;

use InvalidArgumentException;
use OWC\Woz\Http\Endpoints\WozSearchQuery;
use OWC\Woz\Tests\TestCase;

final class WozSearchQueryTest extends TestCase
{
    public function test_queries(): void
    {
        $this->assertSame(['kvkNummer' => '12345678'], WozSearchQuery::forKvk('12345678')->toQuery());
        $this->assertSame('kvk', WozSearchQuery::forKvk('12345678')->route());
        $this->assertSame(['nummeraanduidingIdentificatie' => '0000200000000001'], WozSearchQuery::forNummeraanduiding('0000200000000001')->toQuery());
        $this->assertSame(
            ['postcode' => '1234AB', 'huisnummer' => 12, 'huisletter' => 'a', 'huisnummertoevoeging' => '2'],
            WozSearchQuery::forAddress('1234 ab', 12, 'a', '2')->toQuery()
        );
        $this->assertSame(['postcode' => '1234AB', 'huisnummer' => 12], WozSearchQuery::forAddress('1234AB', 12)->toQuery());
        $this->assertSame('address', WozSearchQuery::forAddress('1234AB', 12)->route());
    }

    /**
     * @dataProvider invalidProvider
     */
    public function test_invalid_input_throws_without_value(callable $factory, string $value): void
    {
        try {
            $factory();
            $this->fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringNotContainsString($value, $e->getMessage());
        }
    }

    public static function invalidProvider(): array
    {
        return [
            'kvk 7 digits' => [fn () => WozSearchQuery::forKvk('1234567'), '1234567'],
            'kvk letter' => [fn () => WozSearchQuery::forKvk('1234567a'), '1234567a'],
            'nummeraanduiding' => [fn () => WozSearchQuery::forNummeraanduiding('123'), '123'],
            'postcode leading zero' => [fn () => WozSearchQuery::forAddress('0123AB', 1), '0123AB'],
            'house number 0' => [fn () => WozSearchQuery::forAddress('1234AB', 0), '1234AB'],
            'two letters' => [fn () => WozSearchQuery::forAddress('1234AB', 1, 'AB'), '1234AB'],
            'long addition' => [fn () => WozSearchQuery::forAddress('1234AB', 1, '', 'ABCDE'), 'ABCDE'],
        ];
    }
}
