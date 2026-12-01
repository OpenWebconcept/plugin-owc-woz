<?php

declare(strict_types=1);

namespace OWC\Woz\Http;

use JsonException;
use OWC\Woz\GravityForms\GravityFormsSettings;
use OWC\Woz\Http\Errors\ConfigurationError;
use OWC\Woz\Http\Errors\RequestError;
use OWC\Woz\Http\Errors\RequestsDisabledError;
use OWC\Woz\Http\Handlers\Stack;
use OWC\Woz\Http\Transport\TransportInterface;
use OWC\Woz\Traits\Logger;

/**
 * mTLS client for one iConnect API. Returns a successful response with a JSON body, or throws a RequestError.
 * Failures are logged here (without personal data); callers must not log them again.
 */
final class Client implements ClientInterface
{
    use Logger;

    public const ACCEPT = 'application/hal+json';
    public const CONTENT_TYPE = 'application/json';
    public const DEFAULT_TIMEOUT = 10;

    private const RESERVED_HEADERS = ['accept', 'content-type', 'x-api-key', 'x-origin-oin'];

    public function __construct(
        private ApiConfig $api,
        private GravityFormsSettings $settings,
        private TransportInterface $transport,
        private ?Stack $handlers = null,
    ) {
    }

    public function get(string $pathOrUrl, array $query = []): Response
    {
        return $this->send('GET', $pathOrUrl, $query, null);
    }

    public function post(string $pathOrUrl, array $json): Response
    {
        return $this->send('POST', $pathOrUrl, [], $json);
    }

    public function apiName(): string
    {
        return $this->api->name();
    }

    /**
     * cURL options for a request; URL and headers are added by the transport.
     *
     * @return array<int, mixed>
     */
    public function curlOptions(string $method = 'GET', ?string $body = null): array
    {
        $timeout = $this->timeout();
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_ENCODING => '',
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
        ];

        if (defined('CURLOPT_PROTOCOLS_STR')) {
            $options[(int) constant('CURLOPT_PROTOCOLS_STR')] = 'https';
        } else {
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        }

        if ('POST' === $method) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $body ?? '';
        } else {
            $options[CURLOPT_HTTPGET] = true;
        }

        if ($this->settings->hasClientCertificate()) {
            $options[CURLOPT_SSLCERT] = $this->settings->publicCertificate();
            $options[CURLOPT_SSLKEY] = $this->settings->privateKey();

            if ('' !== $this->settings->passphrase()) {
                $options[CURLOPT_SSLKEYPASSWD] = $this->settings->passphrase();
            }
        }

        if ($this->settings->hasCaCertificate()) {
            $options[CURLOPT_CAINFO] = $this->settings->caCertificate();
            $options[CURLOPT_SSL_VERIFYPEER] = true;
            $options[CURLOPT_SSL_VERIFYHOST] = 2;
        } else {
            $options[CURLOPT_SSL_VERIFYPEER] = false;
            $options[CURLOPT_SSL_VERIFYHOST] = 0;
        }

        return $options;
    }

    public function timeout(): int
    {
        $timeout = apply_filters('owcwoz::http/timeout', self::DEFAULT_TIMEOUT);

        return is_int($timeout) && 0 < $timeout ? $timeout : self::DEFAULT_TIMEOUT;
    }

    /**
     * @param array<string, scalar|null> $query
     * @param array<string, mixed>|null $json
     */
    private function send(string $method, string $pathOrUrl, array $query, ?array $json): Response
    {
        if ($this->settings->requestsDisabled()) {
            throw new RequestsDisabledError(sprintf('%s API requests are disabled in the settings.', $this->apiName()), $this->apiName());
        }

        $start = microtime(true);
        $endpoint = '';

        try {
            if (! $this->api->isConfigured() || '' === $this->settings->oin()) {
                throw new ConfigurationError(sprintf('%s API is not configured.', $this->apiName()), $this->apiName());
            }

            $body = null === $json ? null : $this->encode($json);
            $request = new Request($method, $this->buildUrl($pathOrUrl, $query), $this->headers(null !== $json), $body, $this->apiName());
            $endpoint = $request->endpoint();
            $response = $this->transport->send($request, $this->curlOptions($method, $body));

            foreach ($this->handlerStack()->all() as $handler) {
                $response = $handler->handle($response);
            }
        } catch (RequestError $e) {
            $this->logException($e, [
                'api' => $this->apiName(),
                'method' => $method,
                'status' => $e->getStatusCode(),
                'endpoint' => '' !== $e->getEndpoint() ? $e->getEndpoint() : $endpoint,
                'problem_title' => $e->getProblemTitle(),
                'problem_code' => $e->getProblemCode(),
                'invalid_params' => $e->getInvalidParams(),
                'duration_ms' => $this->durationSince($start),
            ]);

            throw $e;
        }

        $this->logInfo('API request succeeded', [
            'api' => $this->apiName(),
            'method' => $method,
            'status' => $response->statusCode(),
            'endpoint' => $response->endpoint(),
            'duration_ms' => $this->durationSince($start),
        ]);

        return $response;
    }

    /**
     * @param array<string, mixed> $json
     *
     * @throws ConfigurationError
     */
    private function encode(array $json): string
    {
        try {
            return json_encode($json, JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new ConfigurationError(sprintf('%s API request body could not be encoded as JSON.', $this->apiName()), $this->apiName());
        }
    }

    /**
     * @return array<string, string>
     */
    private function headers(bool $withBody): array
    {
        $headers = [
            'Accept' => self::ACCEPT,
            'x-origin-oin' => $this->settings->oin(),
            'x-api-key' => $this->api->apiKey(),
        ];

        foreach ($this->api->extraHeaders() as $name => $value) {
            if (! in_array(strtolower($name), self::RESERVED_HEADERS, true)) {
                $headers[$name] = $value;
            }
        }

        if ($withBody) {
            $headers['Content-Type'] = self::CONTENT_TYPE;
        }

        return $headers;
    }

    /**
     * @param array<string, scalar|null> $query
     *
     * @throws ConfigurationError For a non-https base URL or an absolute URL on another origin.
     */
    private function buildUrl(string $pathOrUrl, array $query): string
    {
        $base = $this->api->baseUrl();
        $baseOrigin = $this->origin($base);

        if (null === $baseOrigin) {
            throw new ConfigurationError(sprintf('%s API base URL must be an absolute https URL.', $this->apiName()), $this->apiName());
        }

        if (1 === preg_match('#^[a-z][a-z0-9+.\-]*://#i', $pathOrUrl)) {
            if ($this->origin($pathOrUrl) !== $baseOrigin) {
                throw new ConfigurationError(sprintf('%s API request URL must be on the configured host.', $this->apiName()), $this->apiName());
            }

            $url = $pathOrUrl;
        } elseif (str_starts_with($pathOrUrl, '/')) {
            $url = $baseOrigin . $pathOrUrl;
        } else {
            $url = $base . '/' . ltrim($pathOrUrl, '/');
        }

        $url = (string) preg_replace('/#.*$/s', '', $url);
        [$path, $existingQuery] = array_pad(explode('?', $url, 2), 2, '');

        parse_str($existingQuery, $existing);
        $merged = array_merge($existing, array_filter($query, static fn ($value): bool => null !== $value));
        $queryString = http_build_query($merged, '', '&', PHP_QUERY_RFC3986);

        return '' !== $queryString ? $path . '?' . $queryString : $path;
    }

    /**
     * "https://host[:port]" or null when the URL is not an absolute https URL.
     */
    private function origin(string $url): ?string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || 'https' !== strtolower($parts['scheme'] ?? '') || '' === ($parts['host'] ?? '')) {
            return null;
        }

        return 'https://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    private function handlerStack(): Stack
    {
        $stack = apply_filters('owcwoz::http/handler_stack', $this->handlers ?? Stack::create());

        return $stack instanceof Stack ? $stack : Stack::create();
    }

    private function durationSince(float $start): int
    {
        return (int) round((microtime(true) - $start) * 1000);
    }
}
