<?php

declare(strict_types=1);

namespace OWC\Woz\Services;

use OWC\Woz\Models\WozObject;

/**
 * Mutable state of one DigiD lookup in WozObjectService (internal).
 *
 * @internal
 */
final class DigiDRun
{
    /** @var array<string, WozObject> Keyed by identificatie; the first one found is kept. */
    public array $objects = [];

    /** @var array<string, list<array<mixed>>|null> WOZ search results per nummeraanduiding (null = failed). */
    public array $searched = [];

    public bool $partial = false;
    public int $brkZaken = 0;
    public int $brkZakenWithoutAddress = 0;
    public int $wozCalls = 0;
    public int $filteredKadastraal = 0;

    public function add(WozObject $object): void
    {
        $this->objects[$object->identificatie] ??= $object;
    }
}
