<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Prefill;

use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Logging\PiiRedactionProcessor;
use OWC\Woz\Prefill\PrefillGateway;
use OWC\Woz\Tests\TestCase;
use RuntimeException;

final class PrefillGatewayTest extends TestCase
{
    private const BSN = '999993653';

    public function test_plugin_missing(): void
    {
        $called = false;
        $gateway = new PrefillGateway(function () use (&$called): object {
            $called = true;

            return new \stdClass();
        });

        $this->assertFalse($gateway->isAvailable());
        $this->assertSame('plugin-missing', $gateway->unavailableReason());
        $this->assertNull($gateway->residentialAddress(self::BSN));
        $this->assertFalse($called);
    }

    public function test_user_model_disabled(): void
    {
        $gateway = $this->gateway(fn (): object => $this->userModel(), false);

        $this->assertSame('user-model-disabled', $gateway->unavailableReason());
        $this->assertNull($gateway->residentialAddress(self::BSN));
    }

    public function test_address_with_nummeraanduiding(): void
    {
        $address = $this->gateway(fn (): object => $this->userModel())->residentialAddress(self::BSN);

        $this->assertNotNull($address);
        $this->assertTrue($address->hasNummeraanduiding());
        $this->assertSame('0000200000000001', $address->nummeraanduidingIdentificatie);
        $this->assertSame('1234AB', $address->postcode);
        $this->assertSame(12, $address->huisnummer);
        $this->assertSame('A', $address->huisletter);
        $this->assertSame('2', $address->huisnummertoevoeging);
    }

    public function test_other_bsn_gives_null(): void
    {
        $this->assertNull($this->gateway(fn (): object => $this->userModel(bsn: '999990019'))->residentialAddress(self::BSN));
    }

    public function test_not_logged_in_gives_null(): void
    {
        $this->assertNull($this->gateway(fn (): object => $this->userModel(loggedIn: false))->residentialAddress(self::BSN));
    }

    public function test_user_model_before_v2_2_falls_back_to_postcode(): void
    {
        $legacy = new class() {
            public function isLoggedIn(): bool
            {
                return true;
            }

            public function bsn(): string
            {
                return '999993653';
            }

            public function zipcode(): string
            {
                return '1234 ab';
            }

            public function houseNumber(): string
            {
                return '12';
            }

            public function houseLetter(): string
            {
                return '';
            }
        };

        $address = $this->gateway(static fn (): object => $legacy)->residentialAddress(self::BSN);

        $this->assertNotNull($address);
        $this->assertSame('', $address->nummeraanduidingIdentificatie);
        $this->assertFalse($address->hasNummeraanduiding());
        $this->assertTrue($address->hasPostcodeHuisnummer());
        $this->assertSame('1234AB', $address->postcode);
    }

    public function test_non_numeric_house_number_is_null(): void
    {
        $address = $this->gateway(fn (): object => $this->userModel(houseNumber: '12a'))->residentialAddress(self::BSN);

        $this->assertNull($address?->huisnummer);
        $this->assertFalse($address?->hasPostcodeHuisnummer());
    }

    public function test_user_model_is_built_once(): void
    {
        $builds = 0;
        $gateway = $this->gateway(function () use (&$builds): object {
            $builds++;

            return $this->userModel();
        });

        $gateway->residentialAddress(self::BSN);
        $gateway->residentialAddress(self::BSN);

        $this->assertSame(1, $builds);
    }

    public function test_throwing_factory_is_logged_without_bsn(): void
    {
        $log = new TestHandler();
        Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs')->getContainer()
            ->set('logger', new Monolog('owcwoz', [$log], [new PiiRedactionProcessor()]));

        $gateway = $this->gateway(static function (): never {
            throw new RuntimeException('BRP request for 999993653 failed');
        });

        $this->assertNull($gateway->residentialAddress(self::BSN));
        $this->assertCount(1, $log->getRecords());
        $this->assertStringNotContainsString(self::BSN, (string) json_encode($log->getRecords()[0]->toArray()));
    }

    /**
     * @param \Closure(): object $factory
     */
    private function gateway(\Closure $factory, bool $userModelEnabled = true): PrefillGateway
    {
        return new class($factory, $userModelEnabled) extends PrefillGateway {
            public function __construct(\Closure $factory, private bool $enabled)
            {
                parent::__construct($factory);
            }

            protected function prefillClassesExist(): bool
            {
                return true;
            }

            protected function userModelEnabled(): bool
            {
                return $this->enabled;
            }
        };
    }

    private function userModel(string $bsn = self::BSN, bool $loggedIn = true, string $houseNumber = '12'): object
    {
        return new class($bsn, $loggedIn, $houseNumber) {
            public function __construct(private string $bsnValue, private bool $loggedIn, private string $houseNumberValue)
            {
            }

            public function isLoggedIn(): bool
            {
                return $this->loggedIn;
            }

            public function bsn(): string
            {
                return $this->bsnValue;
            }

            public function nummeraanduidingIdentificatie(): string
            {
                return '0000200000000001';
            }

            public function zipcode(): string
            {
                return '1234AB';
            }

            public function houseNumber(): string
            {
                return $this->houseNumberValue;
            }

            public function houseLetter(): string
            {
                return 'A';
            }

            public function houseNumberAddition(): string
            {
                return '2';
            }
        };
    }
}
