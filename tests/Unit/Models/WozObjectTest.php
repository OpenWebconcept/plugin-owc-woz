<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Models;

use OWC\Woz\Models\WozObject;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class WozObjectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WP_Mock::userFunction('date_i18n', ['return' => static fn (string $format, int $timestamp): string => gmdate($format, $timestamp)]);
    }

    public function test_latest_waarde_is_the_most_recent_one(): void
    {
        $object = $this->object('search-nummeraanduiding.json');
        $latest = $object->latestWaarde();

        $this->assertNotNull($latest);
        $this->assertSame(310000, $latest->vastgesteldeWaarde);
        $this->assertSame('1-1-2025', $latest->formattedDate());
        $this->assertSame('€ 310.000', $latest->formattedValue());
    }

    public function test_latest_waarde_on_equal_dates_is_the_first(): void
    {
        $object = WozObject::fromArray(['identificatie' => '1', 'waarden' => [
            ['vastgesteldeWaarde' => 1, 'waardepeildatum' => '2025-01-01'],
            ['vastgesteldeWaarde' => 2, 'waardepeildatum' => '2025-01-01'],
            ['vastgesteldeWaarde' => 3, 'waardepeildatum' => 'invalid'],
        ]]);

        $this->assertSame(1, $object->latestWaarde()?->vastgesteldeWaarde);
    }

    /**
     * @dataProvider withoutWaardenProvider
     */
    public function test_no_latest_waarde_without_values(string $fixture): void
    {
        $this->assertNull(WozObject::fromArray($this->fixture('woz/' . $fixture))->latestWaarde());
    }

    public static function withoutWaardenProvider(): array
    {
        return [
            'missing' => ['object-without-waarden.json'],
            'empty' => ['object-empty-waarden.json'],
        ];
    }

    public function test_address_line(): void
    {
        $this->assertSame('Voorbeeldstraat 12A-2, 1234 AB Voorbeeldstad', $this->object('search-postcode-huisnummer.json')->addressLine());
        $this->assertSame('Voorbeeldstraat 12, 1234 AB Voorbeeldstad', $this->object('search-nummeraanduiding.json')->addressLine());
    }

    public function test_address_line_without_address_uses_identification(): void
    {
        $this->assertSame('WOZ-object 800000000001', WozObject::fromArray(['identificatie' => '800000000001'])->addressLine());
    }

    public function test_address_line_with_partial_address(): void
    {
        $object = WozObject::fromArray(['identificatie' => '1', 'aanduiding' => ['woonplaats' => 'Voorbeeldstad']]);

        $this->assertSame('Voorbeeldstad', $object->addressLine());
    }

    public function test_house_number_string_becomes_int(): void
    {
        $this->assertSame(12, WozObject::fromArray(['identificatie' => '1', 'aanduiding' => ['huisnummer' => '12']])->huisnummer);
    }

    public function test_kadastrale_identificaties(): void
    {
        $object = $this->object('search-nummeraanduiding.json');

        $this->assertSame(['10000000000001'], $object->kadastraleIdentificaties);
        $this->assertTrue($object->hasKadastraleGegevens());
        $this->assertTrue($object->belongsToAnyKadastraleZaak(['10000000000001']));
        $this->assertTrue($object->belongsToAnyKadastraleZaak([' 10000000000001 ']));
        $this->assertFalse($object->belongsToAnyKadastraleZaak(['10000000000099']));
        $this->assertFalse($object->belongsToAnyKadastraleZaak([]));
        $this->assertFalse($this->object('search-postcode-huisnummer.json')->hasKadastraleGegevens());
    }

    public function test_round_trip_without_owner_data(): void
    {
        foreach (['search-nummeraanduiding.json', 'search-postcode-huisnummer.json'] as $fixture) {
            $object = $this->object($fixture);

            $this->assertEquals($object, WozObject::fromArray($object->toArray()));
            $this->assertStringNotContainsString('Voorbeeld Eigenaar B.V.', (string) json_encode($object->toArray()));
            $this->assertStringNotContainsString('999990019', (string) json_encode($object->toArray()));
        }
    }

    public function test_validity(): void
    {
        $this->assertTrue($this->object('search-nummeraanduiding.json')->isValid());
        $this->assertFalse(WozObject::fromArray([])->isValid());
    }

    public function test_html_is_kept_as_plain_text(): void
    {
        $object = WozObject::fromArray($this->fixture('woz/object-xss.json'));

        $this->assertStringStartsWith('<script>', $object->addressLine());
    }

    private function object(string $searchFixture): WozObject
    {
        $data = $this->fixture('woz/' . $searchFixture);
        $objects = $data['_embedded']['wozObjecten'] ?? [];
        $this->assertIsArray($objects);
        $this->assertIsArray($objects[0]);

        return WozObject::fromArray($objects[0]);
    }
}
