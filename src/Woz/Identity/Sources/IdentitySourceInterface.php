<?php

declare(strict_types=1);

namespace OWC\Woz\Identity\Sources;

interface IdentitySourceInterface
{
    /**
     * Raw KvK number of the eHerkenning session, or ''.
     */
    public function kvk(): string;

    /**
     * Raw BSN of the DigiD session, or ''.
     */
    public function bsn(): string;
}
