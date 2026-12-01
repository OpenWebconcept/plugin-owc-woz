<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Models;

use OWC\Woz\Models\WozWaarde;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class WozWaardeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        WP_Mock::userFunction('date_i18n', ['return' => static fn (string $format, int $timestamp): string => gmdate($format, $timestamp)]);
    }

    public function test_formatting(): void
    {
        $waarde = WozWaarde::fromArray(['vastgesteldeWaarde' => 310000, 'waardepeildatum' => '2025-01-01']);

        $this->assertSame('€ 310.000', $waarde->formattedValue());
        $this->assertSame('1-1-2025', $waarde->formattedDate());
    }

    public function test_dutch_notation_for_millions_regardless_of_site_language(): void
    {
        $this->assertSame('€ 4.310.000', WozWaarde::fromArray(['vastgesteldeWaarde' => 4310000])->formattedValue());
    }

    public function test_zero_is_a_valid_value(): void
    {
        $this->assertSame('€ 0', WozWaarde::fromArray(['vastgesteldeWaarde' => 0])->formattedValue());
    }

    public function test_numeric_string_value(): void
    {
        $this->assertSame(310000, WozWaarde::fromArray(['vastgesteldeWaarde' => '310000'])->vastgesteldeWaarde);
    }

    public function test_invalid_values_become_null(): void
    {
        $waarde = WozWaarde::fromArray(['vastgesteldeWaarde' => 'abc', 'waardepeildatum' => '2025-13-45']);

        $this->assertNull($waarde->vastgesteldeWaarde);
        $this->assertNull($waarde->waardepeildatum);
        $this->assertSame('—', $waarde->formattedValue());
        $this->assertSame('—', $waarde->formattedDate());
    }

    public function test_to_array_round_trips(): void
    {
        $data = ['vastgesteldeWaarde' => 310000, 'waardepeildatum' => '2025-01-01'];

        $this->assertSame($data, WozWaarde::fromArray($data)->toArray());
        $this->assertSame(['vastgesteldeWaarde' => null, 'waardepeildatum' => null], WozWaarde::fromArray([])->toArray());
    }
}
