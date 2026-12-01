<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Services;

use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\GravityForms\GravityFormsSettings;
use OWC\Woz\Http\Endpoints\SearchKadastraalOnroerendeZaken;
use OWC\Woz\Http\Endpoints\SearchWozObjects;
use OWC\Woz\Http\Errors\ForbiddenError;
use OWC\Woz\Http\Errors\RequestsDisabledError;
use OWC\Woz\Http\Errors\ServerError;
use OWC\Woz\Identity\IdentityResolver;
use OWC\Woz\Identity\Sources\IdentitySourceInterface;
use OWC\Woz\Logging\PiiRedactionProcessor;
use OWC\Woz\Prefill\PrefillGateway;
use OWC\Woz\Prefill\ResidentialAddress;
use OWC\Woz\Services\CacheService;
use OWC\Woz\Services\EncryptionService;
use OWC\Woz\Services\WozObjectService;
use OWC\Woz\Tests\Support\FakeClient;
use OWC\Woz\Tests\Support\RoutingWozClient;
use OWC\Woz\Tests\TestCase;
use UnexpectedValueException;
use WP_Mock;

final class WozObjectServiceTest extends TestCase
{
    private const KEY = 'abcdefghijklmnopqrstuvwxyz0123456789';
    private const BSN = '999993653';
    private const KVK = '12345678';
    private const NAD_1 = '0000200000000001';
    private const NAD_2 = '0000200000000002';

    private RoutingWozClient $woz;
    private FakeClient $brkClient;
    private TestHandler $log;
    private EncryptionService $encryption;

    /** @var list<string> */
    private array $cacheWrites = [];

    private int $identityCalls = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->woz = new RoutingWozClient();
        $this->brkClient = new FakeClient('BRK');
        $this->log = new TestHandler();
        $this->encryption = new EncryptionService(self::KEY);
        $this->cacheWrites = [];
        $this->identityCalls = 0;

        Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs')->getContainer()
            ->set('logger', new Monolog('owcwoz', [$this->log], [new PiiRedactionProcessor()]));

        WP_Mock::userFunction('wp_get_environment_type', ['return' => 'production']);
        WP_Mock::userFunction('set_transient', [
            'return' => function (string $key, string $payload): bool {
                $this->cacheWrites[] = $payload;

                return true;
            },
        ]);
    }

    public function test_not_logged_in(): void
    {
        $result = $this->service(identity: [])->getResult();

        $this->assertSame('unauthenticated', $result->status());
        $this->assertSame([], $this->woz->calls);
    }

    public function test_kvk_returns_objects_and_caches_them(): void
    {
        $this->noCache();
        $this->woz->on('kvkNummer', self::KVK, ['_embedded' => ['wozObjecten' => [
            ['identificatie' => '1'], ['identificatie' => '2'], ['identificatie' => '3'],
        ]]]);

        $result = $this->service(identity: ['kvk' => self::KVK])->getResult();

        $this->assertSame('ok', $result->status());
        $this->assertCount(3, $result->objects());
        $this->assertCount(1, $this->cacheWrites);
        $this->assertCount(3, $this->encryption->decrypt($this->cacheWrites[0], $this->cache()->key('kvk', self::KVK)));
    }

    public function test_kvk_cache_hit_skips_api(): void
    {
        $cache = $this->cache();
        $key = $cache->key('kvk', self::KVK);
        WP_Mock::userFunction('get_transient', ['return' => $this->encryption->encrypt([['identificatie' => '800000000001']], $key)]);

        $result = $this->service(identity: ['kvk' => self::KVK])->getResult();

        $this->assertSame('ok', $result->status());
        $this->assertSame([], $this->woz->calls);
    }

    public function test_bsn_without_any_source_is_unavailable(): void
    {
        $this->noCache();

        $result = $this->service(prefill: null)->getResult();

        $this->assertSame('unavailable', $result->status());
        $this->assertSame([], $this->woz->calls);
        $this->assertSame([], $this->brkClient->calls);
    }

    public function test_bsn_prefill_only_with_nummeraanduiding(): void
    {
        $this->noCache();
        $this->woz->onFixture('nummeraanduidingIdentificatie', self::NAD_1, 'woz/search-nummeraanduiding.json');

        $result = $this->service(prefill: $this->address(self::NAD_1))->getResult();

        $this->assertSame('ok', $result->status());
        $this->assertCount(1, $this->woz->calls);
        $this->assertSame(self::NAD_1, $this->woz->calls[0]['nummeraanduidingIdentificatie']);
        $this->assertArrayNotHasKey('postcode', $this->woz->calls[0]);
    }

    public function test_bsn_prefill_only_falls_back_to_postcode(): void
    {
        $this->noCache();

        $this->service(prefill: new ResidentialAddress('', '1234AB', 12, 'A'))->getResult();

        $this->assertSame('1234AB', $this->woz->calls[0]['postcode']);
        $this->assertSame(12, $this->woz->calls[0]['huisnummer']);
        $this->assertSame('A', $this->woz->calls[0]['huisletter']);
    }

    public function test_bsn_prefill_only_without_searchable_address_is_empty(): void
    {
        $this->noCache();

        $result = $this->service(prefill: new ResidentialAddress('', '', null))->getResult();

        $this->assertSame('empty', $result->status());
        $this->assertSame([], $this->woz->calls);
    }

    public function test_bsn_prefill_only_without_address_is_unavailable(): void
    {
        $this->noCache();

        $this->assertSame('unavailable', $this->service(prefill: false)->getResult()->status());
    }

    public function test_bsn_brk_only(): void
    {
        $this->noCache();
        $this->brkClient->respondWithFixture('brk/search-bsn.json');
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, $this->objects('800000000001', '10000000000001'));
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_2, $this->objects('800000000002', '10000000000002'));

        $result = $this->service(brk: true, prefill: null)->getResult();

        $this->assertSame('ok', $result->status());
        $this->assertCount(2, $result->objects());
        $this->assertCount(2, $this->woz->calls);
        $this->assertSame(self::BSN, $this->brkClient->calls[0]['json']['burgerservicenummer'] ?? null);
        $this->assertSame(0, $this->countBsnInWozCalls());
    }

    public function test_owner_occupier_is_searched_and_shown_once(): void
    {
        $this->noCache();
        $this->brkClient->respondWithFixture('brk/search-bsn.json');
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, $this->objects('800000000001', '10000000000001'));

        $result = $this->service(brk: true, prefill: $this->address(self::NAD_1))->getResult();

        $this->assertSame(1, $this->woz->callsWith('nummeraanduidingIdentificatie', self::NAD_1));
        $this->assertSame(['800000000001'], array_map(static fn ($o): string => $o->identificatie, $result->objects()));
    }

    public function test_tenant_without_brk_parcels(): void
    {
        $this->noCache();
        $this->brkClient->respondWithFixture('brk/search-bsn-empty.json');
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, $this->objects('800000000010'));

        $result = $this->service(brk: true, prefill: $this->address(self::NAD_1))->getResult();

        $this->assertSame('ok', $result->status());
        $this->assertFalse($result->isPartial());
        $this->assertCount(1, $this->cacheWrites);
    }

    public function test_cross_check_filters_objects_of_other_parcels_from_brk_only(): void
    {
        $this->noCache();
        $this->brkClient->respondWithFixture('brk/search-bsn.json');
        $this->woz->onFixture('nummeraanduidingIdentificatie', self::NAD_1, 'woz/search-nummeraanduiding-other-koz.json');

        $this->assertSame('empty', $this->service(brk: true, prefill: null)->getResult()->status());

        $this->brkClient->respondWithFixture('brk/search-bsn.json');
        $kept = $this->service(brk: true, prefill: $this->address(self::NAD_1))->getResult();
        $this->assertSame(['800000000099'], array_map(static fn ($o): string => $o->identificatie, $kept->objects()));
    }

    public function test_cross_check_can_be_disabled(): void
    {
        $this->noCache();
        WP_Mock::onFilter('owcwoz::brk/match-kadastraal')->with(true)->reply(false);
        $this->brkClient->respondWithFixture('brk/search-bsn.json');
        $this->woz->onFixture('nummeraanduidingIdentificatie', self::NAD_1, 'woz/search-nummeraanduiding-other-koz.json');

        $this->assertCount(1, $this->service(brk: true, prefill: null)->getResult()->objects());
    }

    public function test_objects_without_cadastral_data_are_kept(): void
    {
        $this->noCache();
        $this->brkClient->respondWithFixture('brk/search-bsn.json');
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, $this->objects('800000000050'));

        $this->assertCount(1, $this->service(brk: true, prefill: null)->getResult()->objects());
    }

    public function test_max_addresses_makes_result_partial(): void
    {
        $this->noCache();
        WP_Mock::onFilter('owcwoz::brk/max-addresses')->with(25)->reply(2);
        $this->brkClient->respondWithFixture('brk/search-bsn-shared-address.json');
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, $this->objects('800000000001'));

        $result = $this->service(brk: true, prefill: null)->getResult();

        $this->assertCount(2, $this->woz->calls);
        $this->assertTrue($result->isPartial());
        $this->assertSame([], $this->cacheWrites);
    }

    public function test_failing_brk_with_address_result_is_partial(): void
    {
        $this->noCache();
        $this->brkClient->fail(new ForbiddenError('BRK API request failed', 'BRK', '/x', 403));
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, $this->objects('800000000010'));

        $result = $this->service(brk: true, prefill: $this->address(self::NAD_1))->getResult();

        $this->assertSame('ok', $result->status());
        $this->assertTrue($result->isPartial());
        $this->assertSame([], $this->cacheWrites);
        $this->assertSame([], array_filter($this->log->getRecords(), static fn ($r): bool => 'ERROR' === $r->level->getName() || 'WARNING' === $r->level->getName()));
    }

    public function test_one_failing_woz_call_is_partial(): void
    {
        $this->noCache();
        $this->brkClient->respondWithFixture('brk/search-bsn.json');
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, new ServerError('WOZ API request failed'));
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_2, $this->objects('800000000002'));

        $result = $this->service(brk: true, prefill: null)->getResult();

        $this->assertTrue($result->isPartial());
        $this->assertCount(1, $result->objects());
    }

    public function test_everything_failing_is_an_error(): void
    {
        $this->noCache();
        $this->brkClient->fail(new ServerError('BRK API request failed'));
        $this->woz->on('nummeraanduidingIdentificatie', self::NAD_1, new ServerError('WOZ API request failed'));

        $this->assertSame('error', $this->service(brk: true, prefill: $this->address(self::NAD_1))->getResult()->status());

        $this->brkClient->fail(new ServerError('BRK API request failed'));
        $this->assertSame('error', $this->service(brk: true, prefill: null)->getResult()->status());
    }

    public function test_requests_disabled_is_unavailable(): void
    {
        $this->noCache();
        $this->brkClient->fail(new RequestsDisabledError('disabled'));

        $this->assertSame('unavailable', $this->service(brk: true, prefill: $this->address(self::NAD_1))->getResult()->status());
        $this->assertSame([], $this->woz->calls);

        $this->woz->on('kvkNummer', self::KVK, new RequestsDisabledError('disabled'));
        $this->assertSame('unavailable', $this->service(identity: ['kvk' => self::KVK])->getResult()->status());
    }

    public function test_kvk_server_error_is_error_and_not_logged_again(): void
    {
        $this->noCache();
        $this->woz->on('kvkNummer', self::KVK, new ServerError('WOZ API request failed'));

        $this->assertSame('error', $this->service(identity: ['kvk' => self::KVK])->getResult()->status());
        $this->assertSame([], $this->cacheWrites);
        $this->assertSame([], $this->log->getRecords());
    }

    public function test_unexpected_value_is_logged_without_personal_data(): void
    {
        $this->noCache();
        $this->woz->on('kvkNummer', self::KVK, new UnexpectedValueException('broken'));

        $this->assertSame('error', $this->service(identity: ['kvk' => self::KVK])->getResult()->status());

        $records = $this->log->getRecords();
        $this->assertCount(1, $records);
        $serialized = (string) json_encode($records[0]->toArray());
        $this->assertStringNotContainsString(self::KVK, $serialized);
        $this->assertStringNotContainsString('1234AB', $serialized);
    }

    public function test_empty_kvk_result_is_cached(): void
    {
        $this->noCache();

        $result = $this->service(identity: ['kvk' => self::KVK])->getResult();

        $this->assertSame('empty', $result->status());
        $this->assertCount(1, $this->cacheWrites);
    }

    public function test_result_is_memoized(): void
    {
        $this->noCache();
        $service = $this->service(identity: ['kvk' => self::KVK]);

        $service->getResult();
        $service->getResult();

        $this->assertSame(1, $this->identityCalls);
        $this->assertCount(1, $this->woz->calls);
    }

    public function test_summary_log_contains_counts_only(): void
    {
        $this->noCache();
        $this->brkClient->respondWithFixture('brk/search-bsn.json');

        $this->service(brk: true, prefill: null)->getResult();

        $this->assertTrue($this->log->hasInfoThatContains('WOZ DigiD route completed'));
        $this->assertStringNotContainsString(self::BSN, (string) json_encode(array_map(static fn ($r): array => $r->toArray(), $this->log->getRecords())));
    }

    /**
     * @param array<string, string>|null $identity Null means a DigiD session with BSN.
     * @param ResidentialAddress|false|null $prefill Null: prefill unavailable; false: available without address.
     */
    private function service(?array $identity = null, bool $brk = false, ResidentialAddress|false|null $prefill = null): WozObjectService
    {
        $identity ??= ['bsn' => self::BSN];
        $test = $this;

        $source = new class($identity, function () use ($test): void {
            $test->identityCalls++;
        }) implements IdentitySourceInterface {
            /**
             * @param array<string, string> $identity
             */
            public function __construct(private array $identity, private \Closure $onCall)
            {
            }

            public function kvk(): string
            {
                ($this->onCall)();

                return $this->identity['kvk'] ?? '';
            }

            public function bsn(): string
            {
                return $this->identity['bsn'] ?? '';
            }
        };

        $gateway = new class($prefill) extends PrefillGateway {
            public function __construct(private ResidentialAddress|false|null $address)
            {
                parent::__construct();
            }

            public function unavailableReason(): ?string
            {
                return null === $this->address ? self::REASON_PLUGIN_MISSING : null;
            }

            public function residentialAddress(string $bsn): ?ResidentialAddress
            {
                return $this->address instanceof ResidentialAddress ? $this->address : null;
            }
        };

        $settings = GravityFormsSettings::fromArray($brk ? [
            'owc-woz-brk-enabled' => '1',
            'owc-woz-brk-base-url' => 'https://lab.api.mijniconnect.nl/iconnect/apihcbrk/v2',
            'owc-woz-brk-api-key' => 'brk-key',
            'owc-woz-oin-number' => '00000001234567890000',
        ] : []);

        return new WozObjectService(
            new IdentityResolver([$source]),
            new SearchWozObjects($this->woz),
            new SearchKadastraalOnroerendeZaken($this->brkClient),
            $this->cache(),
            $gateway,
            $settings
        );
    }

    private function cache(): CacheService
    {
        return new CacheService($this->encryption);
    }

    private function noCache(): void
    {
        WP_Mock::userFunction('get_transient', ['return' => false]);
    }

    private function address(string $nummeraanduiding): ResidentialAddress
    {
        return new ResidentialAddress($nummeraanduiding, '1234AB', 12);
    }

    /**
     * @return array<string, mixed>
     */
    private function objects(string $identificatie, ?string $kadastraleIdentificatie = null): array
    {
        $object = ['identificatie' => $identificatie, 'aanduiding' => ['straat' => 'Voorbeeldstraat', 'huisnummer' => 12]];

        if (null !== $kadastraleIdentificatie) {
            $object['kadastraalOnroerendeZaken'] = [['identificatie' => $kadastraleIdentificatie]];
        }

        return ['_embedded' => ['wozObjecten' => [$object]]];
    }

    private function countBsnInWozCalls(): int
    {
        return substr_count((string) json_encode($this->woz->calls), self::BSN);
    }
}
