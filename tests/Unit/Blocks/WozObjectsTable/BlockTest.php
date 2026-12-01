<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Blocks\WozObjectsTable;

use Mockery;
use Mockery\MockInterface;
use OWC\Woz\Blocks\WozObjectsTable\Block;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Models\WozObject;
use OWC\Woz\Services\Result;
use OWC\Woz\Services\WozObjectService;
use OWC\Woz\Tests\TestCase;
use RuntimeException;
use WP_Mock;

final class BlockTest extends TestCase
{
    /** @var WozObjectService&MockInterface */
    private WozObjectService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Plugin::getInstance(dirname(__DIR__, 4));
        $this->service = Mockery::mock(WozObjectService::class);

        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES);
        WP_Mock::userFunction('esc_html', ['return' => $escape]);
        WP_Mock::userFunction('esc_attr', ['return' => $escape]);
        WP_Mock::userFunction('esc_attr__', ['return' => $escape]);
        WP_Mock::userFunction('esc_html_e', ['return' => static function (string $text): void {
            echo htmlspecialchars($text, ENT_QUOTES);
        }]);
        WP_Mock::userFunction('date_i18n', ['return' => static fn (string $format, int $timestamp): string => gmdate($format, $timestamp)]);
    }

    protected function tearDown(): void
    {
        unset($_GET['context']);
        parent::tearDown();
    }

    public function test_editor_placeholder_without_service_call(): void
    {
        $block = new class($this->service) extends Block {
            public function isBlockEditor(): bool
            {
                return true;
            }
        };
        $this->service->shouldNotReceive('getResult');

        $this->assertStringContainsString('WOZ-objecten overzicht', $block->render());
    }

    public function test_ok_result_renders_table(): void
    {
        $this->serviceReturns(Result::fromObjects([$this->object('woz/search-nummeraanduiding.json')], 'bsn'));

        $html = (new Block($this->service))->render();

        $this->assertStringContainsString('<figure class="wp-block-table owc-woz-objects-table">', $html);
        $this->assertStringContainsString('<table class="owc-woz-objects-table__table">', $html);
        $this->assertSame(3, substr_count($html, '<th scope="col"'));
        $this->assertStringContainsString('WOZ Object', $html);
        $this->assertStringContainsString('WOZ Waardepeildatum', $html);
        $this->assertStringContainsString('WOZ Vastgestelde Waarde', $html);
        $this->assertStringContainsString('1-1-2025', $html);
        $this->assertStringContainsString('€ 310.000', $html);
        $this->assertStringContainsString('data-label="WOZ Object"', $html);
        $this->assertStringContainsString('Voorbeeldstraat 12, 1234 AB Voorbeeldstad', $html);
        $this->assertStringNotContainsString('Voorbeeld Eigenaar B.V.', $html);
        $this->assertStringNotContainsString('--partial', $html);
    }

    public function test_object_without_values_shows_dashes(): void
    {
        $object = WozObject::fromArray($this->fixture('woz/object-without-waarden.json'));
        $rows = (new Block($this->service))->prepareRows([$object]);

        $this->assertSame('—', $rows[0]['date']);
        $this->assertSame('—', $rows[0]['value']);
    }

    public function test_output_is_escaped(): void
    {
        $this->serviceReturns(Result::fromObjects([WozObject::fromArray($this->fixture('woz/object-xss.json'))], 'bsn'));

        $html = (new Block($this->service))->render();

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    /**
     * @dataProvider statusProvider
     */
    public function test_status_messages(Result $result, string $status): void
    {
        $this->serviceReturns($result);

        $html = (new Block($this->service))->render();

        $this->assertStringContainsString('owc-woz-objects-table__message--' . $status, $html);
        $this->assertStringContainsString($result->message(), $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringNotContainsString('<table', $html);
    }

    public static function statusProvider(): array
    {
        return [
            'unauthenticated' => [Result::unauthenticated(), 'unauthenticated'],
            'unavailable' => [Result::unavailable(), 'unavailable'],
            'empty' => [Result::fromObjects([], 'kvk'), 'empty'],
            'error' => [Result::error(), 'error'],
        ];
    }

    public function test_partial_result_shows_notice_before_table(): void
    {
        $this->serviceReturns(Result::fromObjects([$this->object('woz/search-nummeraanduiding.json')], 'bsn', true));

        $html = (new Block($this->service))->render();

        $this->assertStringContainsString('owc-woz-objects-table__message--partial', $html);
        $this->assertLessThan(strpos($html, '<table'), strpos($html, '--partial'));
    }

    public function test_throwing_service_renders_error(): void
    {
        $this->service->shouldReceive('getResult')->andThrow(new RuntimeException('boom'));

        $this->assertStringContainsString('--error', (new Block($this->service))->render());
    }

    public function test_attributes_and_query_do_not_influence_rendering(): void
    {
        $_GET['context'] = 'view';
        WP_Mock::userFunction('wp_unslash', ['return' => static fn (string $value): string => $value]);
        WP_Mock::userFunction('sanitize_key', ['return' => static fn (string $value): string => strtolower($value)]);
        $this->serviceReturns(Result::unauthenticated());

        $html = (new Block($this->service))->render(['kvk' => '12345678', 'bsn' => '999993653']);

        $this->assertStringContainsString('--unauthenticated', $html);
    }

    private function serviceReturns(Result $result): void
    {
        $this->service->shouldReceive('getResult')->andReturn($result);
    }

    private function object(string $fixture): WozObject
    {
        $objects = $this->fixture($fixture)['_embedded']['wozObjecten'] ?? [];
        $this->assertIsArray($objects);
        $this->assertIsArray($objects[0]);

        return WozObject::fromArray($objects[0]);
    }
}
