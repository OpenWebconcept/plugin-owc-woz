<?php

declare(strict_types=1);

namespace OWC\Woz\Identity\Sources;

use OWC\IdpUserData\DigiDSession;
use OWC\IdpUserData\eHerkenningSession;

/**
 * Sessions exposed through owc/idp-userdata (filter based).
 */
final class IdpUserDataSource implements IdentitySourceInterface
{
    public function kvk(): string
    {
        if (! class_exists(eHerkenningSession::class) || ! eHerkenningSession::isLoggedIn()) {
            return '';
        }

        return eHerkenningSession::getUserData()?->getKvk() ?? '';
    }

    public function bsn(): string
    {
        if (! class_exists(DigiDSession::class) || ! DigiDSession::isLoggedIn()) {
            return '';
        }

        return DigiDSession::getUserData()?->getBsn() ?? '';
    }
}
