<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Models;

use OWC\Woz\Models\KadastraalOnroerendeZaak;
use OWC\Woz\Tests\TestCase;

final class KadastraalOnroerendeZaakTest extends TestCase
{
    public function test_maps_identification_type_and_addresses_only(): void
    {
        $data = $this->fixture('brk/search-bsn.json')['_embedded']['kadastraalOnroerendeZaken'][1];
        $this->assertIsArray($data);

        $zaak = KadastraalOnroerendeZaak::fromArray($data);

        $this->assertSame('10000000000002', $zaak->identificatie);
        $this->assertSame('appartementsrecht', $zaak->type);
        $this->assertSame(['0000200000000002'], $zaak->nummeraanduidingIdentificaties);
        $this->assertTrue($zaak->hasAddress());
        $this->assertSame(['identificatie', 'type', 'nummeraanduidingIdentificaties'], array_keys(get_object_vars($zaak)));
    }

    public function test_invalid_nummeraanduidingen_are_ignored(): void
    {
        $data = $this->fixture('brk/search-bsn-invalid-nummeraanduiding.json')['_embedded']['kadastraalOnroerendeZaken'][0];
        $this->assertIsArray($data);

        $zaak = KadastraalOnroerendeZaak::fromArray($data);

        $this->assertSame([], $zaak->nummeraanduidingIdentificaties);
        $this->assertFalse($zaak->hasAddress());
    }

    public function test_validity(): void
    {
        $this->assertFalse(KadastraalOnroerendeZaak::fromArray([])->isValid());
    }
}
