<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Http\Endpoints;

use InvalidArgumentException;
use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Http\Endpoints\SearchKadastraalOnroerendeZaken;
use OWC\Woz\Http\Errors\ForbiddenError;
use OWC\Woz\Logging\PiiRedactionProcessor;
use OWC\Woz\Tests\Support\FakeClient;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class SearchKadastraalOnroerendeZakenTest extends TestCase
{
    private const BSN = '999993653';

    private TestHandler $log;

    protected function setUp(): void
    {
        parent::setUp();
        $this->log = new TestHandler();
        Plugin::getInstance(dirname(__DIR__, 3) . '/Stubs')->getContainer()
            ->set('logger', new Monolog('owcwoz', [$this->log], [new PiiRedactionProcessor()]));
    }

    public function test_search_by_bsn(): void
    {
        $client = (new FakeClient('BRK'))->respondWithFixture('brk/search-bsn.json');

        $result = (new SearchKadastraalOnroerendeZaken($client))->search(self::BSN);

        $this->assertCount(1, $client->calls);
        $this->assertSame('POST', $client->calls[0]['method']);
        $this->assertSame('kadastraalonroerendezaken', $client->calls[0]['path']);
        $this->assertSame(['burgerservicenummer' => self::BSN, 'fields' => 'identificatie,type,adressen'], $client->calls[0]['json']);
        $this->assertCount(3, $result->zaken());
        $this->assertSame(['0000200000000001', '0000200000000002'], $result->nummeraanduidingIdentificaties());
        $this->assertSame(1, $result->zakenWithoutAddress());
        $this->assertSame(['10000000000001', '10000000000002', '10000000000003'], $result->kadastraleIdentificaties());
        $this->assertFalse($result->truncated());
        $this->assertTrue($this->log->hasInfoThatContains('BRK search completed'));
        $this->assertLogDoesNotContainBsn();
    }

    public function test_shared_addresses_are_unique(): void
    {
        $client = (new FakeClient('BRK'))->respondWithFixture('brk/search-bsn-shared-address.json');

        $result = (new SearchKadastraalOnroerendeZaken($client))->search(self::BSN);

        $this->assertSame(['0000200000000001', '0000200000000003', '0000200000000004'], $result->nummeraanduidingIdentificaties());
    }

    /**
     * @dataProvider emptyProvider
     */
    public function test_empty_responses(string $fixture): void
    {
        $client = (new FakeClient('BRK'))->respondWithFixture('brk/' . $fixture);

        $this->assertSame([], (new SearchKadastraalOnroerendeZaken($client))->search(self::BSN)->zaken());
    }

    public static function emptyProvider(): array
    {
        return [
            'empty' => ['search-bsn-empty.json'],
            'no embedded' => ['search-bsn-no-embedded.json'],
        ];
    }

    public function test_next_link_marks_result_truncated(): void
    {
        $client = (new FakeClient('BRK'))->respondWithFixture('brk/search-bsn-next.json');

        $this->assertTrue((new SearchKadastraalOnroerendeZaken($client))->search(self::BSN)->truncated());
        $this->assertCount(1, array_filter($this->log->getRecords(), static fn ($record): bool => 'WARNING' === $record->level->getName()));
    }

    public function test_fields_filter_can_remove_fields(): void
    {
        WP_Mock::onFilter('owcwoz::brk/fields')->with('identificatie,type,adressen')->reply('');
        $client = (new FakeClient('BRK'))->respondWithFixture('brk/search-bsn-empty.json');

        (new SearchKadastraalOnroerendeZaken($client))->search(self::BSN);

        $this->assertSame(['burgerservicenummer' => self::BSN], $client->calls[0]['json']);
    }

    /**
     * @dataProvider invalidBsnProvider
     */
    public function test_invalid_bsn_sends_nothing(string $bsn): void
    {
        $client = new FakeClient('BRK');

        try {
            (new SearchKadastraalOnroerendeZaken($client))->search($bsn);
            $this->fail('Expected InvalidArgumentException.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringNotContainsString($bsn, $e->getMessage());
        }

        $this->assertSame([], $client->calls);
    }

    public static function invalidBsnProvider(): array
    {
        return [
            '8 digits' => ['12345678'],
            'letters' => ['abc'],
        ];
    }

    public function test_client_errors_propagate(): void
    {
        $client = (new FakeClient('BRK'))->fail(new ForbiddenError('BRK API request failed'));

        $this->expectException(ForbiddenError::class);

        try {
            (new SearchKadastraalOnroerendeZaken($client))->search(self::BSN);
        } finally {
            $this->assertLogDoesNotContainBsn();
        }
    }

    private function assertLogDoesNotContainBsn(): void
    {
        $serialized = (string) json_encode(array_map(static fn ($record): array => $record->toArray(), $this->log->getRecords()));

        $this->assertStringNotContainsString(self::BSN, $serialized);
    }
}
