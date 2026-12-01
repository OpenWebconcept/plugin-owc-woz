<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Identity;

use OWC\IdpUserData\DigiDUserDataInterface;
use OWC\IdpUserData\eHerkenningUserDataInterface;
use OWC\Woz\Identity\Sources\IdpUserDataSource;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class IdpUserDataSourceTest extends TestCase
{
    public function test_kvk_from_eherkenning_session(): void
    {
        $userData = new class() implements eHerkenningUserDataInterface {
            public function getKvk(): string
            {
                return '69599084';
            }
        };

        WP_Mock::onFilter('owc_eherkenning_is_logged_in')->with(false)->reply(true);
        WP_Mock::onFilter('owc_eherkenning_userdata')->with(null)->reply($userData);

        $this->assertSame('69599084', (new IdpUserDataSource())->kvk());
    }

    public function test_bsn_from_digid_session(): void
    {
        $userData = new class() implements DigiDUserDataInterface {
            public function getBsn(): string
            {
                return '999993653';
            }
        };

        WP_Mock::onFilter('owc_digid_is_logged_in')->with(false)->reply(true);
        WP_Mock::onFilter('owc_digid_userdata')->with(null)->reply($userData);

        $this->assertSame('999993653', (new IdpUserDataSource())->bsn());
    }

    public function test_not_logged_in_gives_empty_strings(): void
    {
        $source = new IdpUserDataSource();

        $this->assertSame('', $source->kvk());
        $this->assertSame('', $source->bsn());
    }

    public function test_logged_in_without_userdata_gives_empty_string(): void
    {
        WP_Mock::onFilter('owc_digid_is_logged_in')->with(false)->reply(true);

        $this->assertSame('', (new IdpUserDataSource())->bsn());
    }
}
