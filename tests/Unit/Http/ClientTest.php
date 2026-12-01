<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Http;

use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\GravityForms\GravityFormsSettings;
use OWC\Woz\Http\ApiConfig;
use OWC\Woz\Http\Client;
use OWC\Woz\Http\Errors\BadRequestError;
use OWC\Woz\Http\Errors\ClientError;
use OWC\Woz\Http\Errors\ConfigurationError;
use OWC\Woz\Http\Errors\ConnectionError;
use OWC\Woz\Http\Errors\ForbiddenError;
use OWC\Woz\Http\Errors\InvalidResponseError;
use OWC\Woz\Http\Errors\NotAcceptableError;
use OWC\Woz\Http\Errors\RequestError;
use OWC\Woz\Http\Errors\RequestsDisabledError;
use OWC\Woz\Http\Errors\ResourceNotFoundError;
use OWC\Woz\Http\Errors\ServerError;
use OWC\Woz\Http\Errors\UnauthenticatedError;
use OWC\Woz\Logging\PiiRedactionProcessor;
use OWC\Woz\Tests\Support\FakeTransport;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class ClientTest extends TestCase
{
    private const WOZ_BASE = 'https://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1';
    private const BRK_BASE = 'https://lab.api.mijniconnect.nl/iconnect/apihcbrk/v2';
    private const OIN = '00000001234567890000';

    private FakeTransport $transport;
    private TestHandler $log;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transport = new FakeTransport();
        $this->log = new TestHandler();
        Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs')->getContainer()
            ->set('logger', new Monolog('owcwoz', [$this->log], [new PiiRedactionProcessor()]));
    }

    public function test_woz_get_sends_exactly_three_headers_and_builds_query(): void
    {
        $this->transport->respondWithFixture(200, 'wozobjecten-empty.json', 'application/hal+json');

        $response = $this->woz()->get('wozobjecten', ['kvkNummer' => '69599084', 'page' => 1, 'x' => null]);

        $request = $this->transport->lastRequest();
        $this->assertSame('GET', $request->method());
        $this->assertSame(self::WOZ_BASE . '/wozobjecten?kvkNummer=69599084&page=1', $request->url());
        $this->assertSame([
            'Accept' => 'application/hal+json',
            'x-origin-oin' => self::OIN,
            'x-api-key' => 'woz-key',
        ], $request->headers());
        $this->assertNull($request->body());
        $this->assertTrue($this->transport->lastOptions()[CURLOPT_HTTPGET]);
        $this->assertArrayHasKey('_embedded', $response->json());
    }

    public function test_brk_post_sends_json_body_and_brk_headers(): void
    {
        $this->transport->respond(200, '{"_embedded":{"kadastraalOnroerendeZaken":[]}}');

        $this->brk()->post('kadastraalonroerendezaken', ['burgerservicenummer' => '999993653', 'fields' => 'identificatie']);

        $request = $this->transport->lastRequest();
        $options = $this->transport->lastOptions();

        $this->assertSame('POST', $request->method());
        $this->assertSame(self::BRK_BASE . '/kadastraalonroerendezaken', $request->url());
        $this->assertSame([
            'Accept' => 'application/hal+json',
            'x-origin-oin' => self::OIN,
            'x-api-key' => 'brk-key',
            'Accept-Crs' => 'epsg:28992',
            'Content-Type' => 'application/json',
        ], $request->headers());
        $this->assertSame('{"burgerservicenummer":"999993653","fields":"identificatie"}', $request->body());
        $this->assertTrue($options[CURLOPT_POST]);
        $this->assertSame($request->body(), $options[CURLOPT_POSTFIELDS]);
    }

    public function test_brk_error_does_not_leak_bsn_or_body(): void
    {
        $this->transport->respondWithFixture(403, 'problem/403.json');

        try {
            $this->brk()->post('kadastraalonroerendezaken', ['burgerservicenummer' => '999993653']);
            $this->fail('Expected ForbiddenError.');
        } catch (ForbiddenError $e) {
            $this->assertStringStartsWith('BRK API request to /iconnect/apihcbrk/v2/kadastraalonroerendezaken failed with HTTP 403', $e->getMessage());
            $this->assertStringNotContainsString('999993653', $e->getMessage());
        }

        $this->assertLogDoesNotContain(['999993653', 'burgerservicenummer', '69599084', 'Verzoek met']);
    }

    public function test_brk_disabled_or_without_key_is_a_configuration_error(): void
    {
        foreach ([['owc-woz-brk-enabled' => '0'], ['owc-woz-brk-api-key' => '']] as $override) {
            try {
                $this->brk($override)->post('kadastraalonroerendezaken', []);
                $this->fail('Expected ConfigurationError.');
            } catch (ConfigurationError $e) {
                $this->assertStringStartsWith('BRK API', $e->getMessage());
            }
        }

        $this->assertSame([], $this->transport->requests);
    }

    public function test_woz_client_does_not_send_accept_crs(): void
    {
        $this->transport->respond(200, '{}');

        $this->woz()->get('wozobjecten');

        $this->assertArrayNotHasKey('Accept-Crs', $this->transport->lastRequest()->headers());
    }

    public function test_absolute_url_on_other_host_is_refused(): void
    {
        $this->expectException(ConfigurationError::class);

        try {
            $this->woz()->get('https://evil.example.test/wozobjecten');
        } finally {
            $this->assertSame([], $this->transport->requests);
        }
    }

    public function test_absolute_url_on_same_host_is_allowed(): void
    {
        $this->transport->respond(200, '{}');

        $this->woz()->get(self::WOZ_BASE . '/wozobjecten?page=2');

        $this->assertSame(self::WOZ_BASE . '/wozobjecten?page=2', $this->transport->lastRequest()->url());
    }

    public function test_http_base_url_is_refused(): void
    {
        $this->expectException(ConfigurationError::class);

        $this->woz(['owc-woz-base-url' => 'http://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1'])->get('wozobjecten');
    }

    public function test_origin_relative_path_merges_query(): void
    {
        $this->transport->respond(200, '{}');

        $this->woz()->get('/iconnect/apihcwoz/v1/wozobjecten?page=2', ['pageSize' => 100]);

        $this->assertSame('https://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1/wozobjecten?page=2&pageSize=100', $this->transport->lastRequest()->url());
    }

    public function test_tls_options_with_certificates_and_ca(): void
    {
        $certificates = dirname(__DIR__, 2) . '/Fixtures/certificates';
        $client = $this->woz([
            'owc-woz-public-certificate' => $certificates . '/a.crt',
            'owc-woz-private-certificate' => $certificates . '/c.key',
            'owc-woz-ca-certificate' => $certificates . '/b.cer',
            'owc-woz-passphrase' => 'geheim',
        ]);

        $options = $client->curlOptions();

        $this->assertSame($certificates . '/a.crt', $options[CURLOPT_SSLCERT]);
        $this->assertSame($certificates . '/c.key', $options[CURLOPT_SSLKEY]);
        $this->assertSame('geheim', $options[CURLOPT_SSLKEYPASSWD]);
        $this->assertSame($certificates . '/b.cer', $options[CURLOPT_CAINFO]);
        $this->assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        $this->assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
        $this->assertFalse($options[CURLOPT_FOLLOWLOCATION]);
    }

    public function test_tls_options_without_certificates(): void
    {
        $certificates = dirname(__DIR__, 2) . '/Fixtures/certificates';
        $options = $this->woz(['owc-woz-public-certificate' => $certificates . '/a.crt'])->curlOptions();

        $this->assertArrayNotHasKey(CURLOPT_SSLCERT, $options);
        $this->assertArrayNotHasKey(CURLOPT_SSLKEY, $options);
        $this->assertArrayNotHasKey(CURLOPT_SSLKEYPASSWD, $options);
        $this->assertArrayNotHasKey(CURLOPT_CAINFO, $options);
        $this->assertFalse($options[CURLOPT_SSL_VERIFYPEER]);
        $this->assertSame(0, $options[CURLOPT_SSL_VERIFYHOST]);
    }

    /**
     * @dataProvider timeoutProvider
     */
    public function test_timeout_filter(mixed $filtered, int $expected): void
    {
        WP_Mock::onFilter('owcwoz::http/timeout')->with(10)->reply($filtered);

        $options = $this->woz()->curlOptions();

        $this->assertSame($expected, $options[CURLOPT_TIMEOUT]);
        $this->assertSame(min(5, $expected), $options[CURLOPT_CONNECTTIMEOUT]);
    }

    public static function timeoutProvider(): array
    {
        return [
            'valid' => [30, 30],
            'string' => ['x', 10],
            'zero' => [0, 10],
            'negative' => [-5, 10],
        ];
    }

    /**
     * @dataProvider statusProvider
     *
     * @param class-string<RequestError> $expected
     */
    public function test_status_maps_to_exception(int $status, string $expected): void
    {
        $fixture = dirname(__DIR__, 2) . '/Fixtures/problem/' . $status . '.json';
        $body = is_file($fixture) ? (string) file_get_contents($fixture) : '{"title":"Fout"}';
        $this->transport->respond($status, $body, ['Content-Type' => 'application/problem+json; charset=utf-8']);

        try {
            $this->woz()->get('wozobjecten', ['kvkNummer' => '69599084']);
            $this->fail('Expected ' . $expected);
        } catch (RequestError $e) {
            $this->assertSame($expected, $e::class);
            $this->assertSame($status, $e->getStatusCode());
            $this->assertStringNotContainsString('69599084', $e->getMessage());
            $this->assertStringNotContainsString('kvkNummer=', $e->getMessage());
            $this->assertStringNotContainsString('Verzoek met', $e->getMessage());
        }

        $this->assertLogDoesNotContain(['69599084', 'Verzoek met', 'kvkNummer=']);
    }

    public static function statusProvider(): array
    {
        return [
            '400' => [400, BadRequestError::class],
            '401' => [401, UnauthenticatedError::class],
            '403' => [403, ForbiddenError::class],
            '404' => [404, ResourceNotFoundError::class],
            '406' => [406, NotAcceptableError::class],
            '500' => [500, ServerError::class],
            '503' => [503, ServerError::class],
            '429' => [429, ClientError::class],
            '302' => [302, RequestError::class],
        ];
    }

    public function test_bad_request_exposes_invalid_param_names_without_reason(): void
    {
        $this->transport->respondWithFixture(400, 'problem/400.json');

        try {
            $this->woz()->get('wozobjecten');
            $this->fail('Expected BadRequestError.');
        } catch (BadRequestError $e) {
            $this->assertSame([['name' => 'kvkNummer', 'code' => 'pattern']], $e->getInvalidParams());
            $this->assertSame('Ten minste één parameter moet worden opgegeven.', $e->getProblemTitle());
            $this->assertStringContainsString('69599084', $e->getProblemDetail());
        }

        $this->assertSame([['name' => 'kvkNummer', 'code' => 'pattern']], $this->log->getRecords()[0]->context['invalid_params']);
    }

    public function test_unauthenticated_is_logged_once_as_warning(): void
    {
        $this->transport->respondWithFixture(401, 'problem/401.json');

        try {
            $this->woz()->get('wozobjecten', ['kvkNummer' => '69599084']);
        } catch (UnauthenticatedError $e) {
            $this->assertSame(401, $e->getStatusCode());
            $this->assertSame('Niet geauthenticeerd.', $e->getProblemTitle());
        }

        $records = $this->log->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('WARNING', $records[0]->level->getName());
        $this->assertSame('/iconnect/apihcwoz/v1/wozobjecten', $records[0]->context['endpoint']);
        $this->assertSame(401, $records[0]->context['status']);
        $this->assertSame('Niet geauthenticeerd.', $records[0]->context['problem_title']);
        $this->assertLogDoesNotContain(['69599084']);
    }

    /**
     * @dataProvider invalidBodyProvider
     */
    public function test_success_without_json_is_invalid_response(string $body): void
    {
        $this->transport->respond(200, $body, ['Content-Type' => 'text/html']);

        $this->expectException(InvalidResponseError::class);

        $this->woz()->get('wozobjecten');
    }

    public static function invalidBodyProvider(): array
    {
        return [
            'html' => ['<html>'],
            'empty' => [''],
        ];
    }

    public function test_requests_disabled_sends_and_logs_nothing(): void
    {
        // No log record also means no owcwoz::exception/intercept action: both only happen in logException().
        $this->expectException(RequestsDisabledError::class);

        try {
            $this->woz(['owc-woz-disable-requests' => '1'])->get('wozobjecten');
        } finally {
            $this->assertSame([], $this->transport->requests);
            $this->assertSame([], $this->log->getRecords());
        }
    }

    public function test_connection_error_is_logged_and_rethrown(): void
    {
        $this->transport->fail(new ConnectionError('WOZ API request to /x failed without response', 'WOZ', '/x'));

        $this->expectException(ConnectionError::class);

        try {
            $this->woz()->get('wozobjecten');
        } finally {
            $this->assertCount(1, $this->log->getRecords());
            $this->assertSame('ERROR', $this->log->getRecords()[0]->level->getName());
        }
    }

    public function test_success_is_logged_as_info(): void
    {
        $this->transport->respond(200, '{}');

        $this->woz()->get('wozobjecten', ['kvkNummer' => '69599084']);

        $this->assertTrue($this->log->hasInfoThatContains('API request succeeded'));
        $this->assertLogDoesNotContain(['69599084']);
    }

    public function test_handler_stack_filter(): void
    {
        $this->transport->respond(404, '{}');
        WP_Mock::onFilter('owcwoz::http/handler_stack')
            ->with(WP_Mock\Functions::type(\OWC\Woz\Http\Handlers\Stack::class))
            ->reply(\OWC\Woz\Http\Handlers\Stack::create()->pull('notfound')->pull('unexpected'));

        $this->assertSame(404, $this->woz()->get('wozobjecten')->statusCode());
    }

    public function test_api_name(): void
    {
        $this->assertSame('WOZ', $this->woz()->apiName());
        $this->assertSame('BRK', $this->brk()->apiName());
    }

    /**
     * @param array<string, string> $override
     */
    private function woz(array $override = []): Client
    {
        $settings = $this->settings($override);

        return new Client(ApiConfig::woz($settings), $settings, $this->transport);
    }

    /**
     * @param array<string, string> $override
     */
    private function brk(array $override = []): Client
    {
        $settings = $this->settings($override);

        return new Client(ApiConfig::brk($settings), $settings, $this->transport);
    }

    /**
     * @param array<string, string> $override
     */
    private function settings(array $override): GravityFormsSettings
    {
        return GravityFormsSettings::fromArray($override + [
            'owc-woz-base-url' => self::WOZ_BASE,
            'owc-woz-api-key' => 'woz-key',
            'owc-woz-oin-number' => self::OIN,
            'owc-woz-brk-enabled' => '1',
            'owc-woz-brk-base-url' => self::BRK_BASE,
            'owc-woz-brk-api-key' => 'brk-key',
        ]);
    }

    /**
     * @param list<string> $needles
     */
    private function assertLogDoesNotContain(array $needles): void
    {
        $serialized = json_encode(array_map(static fn ($record): array => $record->toArray(), $this->log->getRecords()), JSON_UNESCAPED_UNICODE);

        foreach ($needles as $needle) {
            $this->assertStringNotContainsString($needle, (string) $serialized);
        }
    }
}
