<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Http\Endpoints;

use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Http\Endpoints\SearchWozObjects;
use OWC\Woz\Http\Endpoints\WozSearchQuery;
use OWC\Woz\Http\Errors\ServerError;
use OWC\Woz\Tests\Support\FakeClient;
use OWC\Woz\Tests\TestCase;
use UnexpectedValueException;
use WP_Mock;

final class SearchWozObjectsTest extends TestCase
{
    private TestHandler $log;

    protected function setUp(): void
    {
        parent::setUp();
        $this->log = new TestHandler();
        Plugin::getInstance(dirname(__DIR__, 3) . '/Stubs')->getContainer()->set('logger', new Monolog('owcwoz', [$this->log]));
    }

    public function test_follows_pages_and_deduplicates(): void
    {
        $client = (new FakeClient())
            ->respondWithFixture('woz/search-kvk-page-1.json')
            ->respondWithFixture('woz/search-kvk-page-2.json');

        $objects = (new SearchWozObjects($client))->search(WozSearchQuery::forKvk('12345678'));

        $this->assertCount(2, $client->calls);
        $this->assertSame([
            'kvkNummer' => '12345678',
            'page' => 1,
            'pageSize' => 100,
            'fields' => 'identificatie,aanduiding,waarden,kadastraalOnroerendeZaken',
        ], $client->calls[0]['query']);
        $this->assertSame(2, $client->calls[1]['query']['page']);
        $this->assertSame('wozobjecten', $client->calls[1]['path']);
        $this->assertSame(['800000000001', '800000000002'], array_column($objects, 'identificatie'));
    }

    /**
     * @dataProvider emptyProvider
     */
    public function test_empty_responses(string $fixture): void
    {
        $client = (new FakeClient())->respondWithFixture('woz/' . $fixture);

        $this->assertSame([], (new SearchWozObjects($client))->search(WozSearchQuery::forKvk('12345678')));
        $this->assertCount(1, $client->calls);
    }

    public static function emptyProvider(): array
    {
        return [
            'empty' => ['search-empty.json'],
            'no embedded' => ['search-no-embedded.json'],
        ];
    }

    public function test_stops_at_max_pages_with_warning(): void
    {
        WP_Mock::onFilter('owcwoz::search/max-pages')->with(50)->reply(3);
        $client = new FakeClient();

        for ($page = 1; $page <= 5; $page++) {
            $client->respond([
                '_embedded' => ['wozObjecten' => [['identificatie' => 'id-' . $page]]],
                '_links' => ['next' => ['href' => 'https://elsewhere.test/wozobjecten?page=' . ($page + 1)]],
            ]);
        }

        $objects = (new SearchWozObjects($client))->search(WozSearchQuery::forKvk('12345678'));

        $this->assertCount(3, $client->calls);
        $this->assertCount(3, $objects);
        $this->assertSame('wozobjecten', $client->calls[2]['path']);
        $this->assertTrue($this->log->hasWarningThatContains('maximum number of pages'));
    }

    public function test_stops_on_empty_page_even_with_next_link(): void
    {
        $client = (new FakeClient())->respond(['_embedded' => ['wozObjecten' => []], '_links' => ['next' => ['href' => '/x']]]);

        $this->assertSame([], (new SearchWozObjects($client))->search(WozSearchQuery::forKvk('12345678')));
        $this->assertCount(1, $client->calls);
    }

    public function test_fields_filter_can_disable_fields(): void
    {
        WP_Mock::onFilter('owcwoz::search/fields')->with(SearchWozObjects::DEFAULT_FIELDS)->reply('');
        $client = (new FakeClient())->respondWithFixture('woz/search-empty.json');

        (new SearchWozObjects($client))->search(WozSearchQuery::forNummeraanduiding('0000200000000001'));

        $this->assertArrayNotHasKey('fields', $client->calls[0]['query']);
        $this->assertSame('0000200000000001', $client->calls[0]['query']['nummeraanduidingIdentificatie']);
    }

    public function test_client_errors_propagate(): void
    {
        $client = (new FakeClient())->fail(new ServerError('WOZ API request failed'));

        $this->expectException(ServerError::class);

        (new SearchWozObjects($client))->search(WozSearchQuery::forKvk('12345678'));
    }

    public function test_invalid_collection_throws(): void
    {
        $client = (new FakeClient())->respond(['_embedded' => ['wozObjecten' => 'nope']]);

        $this->expectException(UnexpectedValueException::class);

        (new SearchWozObjects($client))->search(WozSearchQuery::forKvk('12345678'));
    }
}
