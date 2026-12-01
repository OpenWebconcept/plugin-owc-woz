<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Transport;

use OWC\Woz\Http\Errors\ConnectionError;
use OWC\Woz\Http\Errors\TimeoutError;
use OWC\Woz\Http\Request;
use OWC\Woz\Http\Response;

final class CurlTransport implements TransportInterface
{
    private const CURLE_OPERATION_TIMEDOUT = 28;

    public function send(Request $request, array $curlOptions): Response
    {
        $headers = [];
        $curl = curl_init();

        $curlOptions[CURLOPT_URL] = $request->url();
        $curlOptions[CURLOPT_HTTPHEADER] = $request->headerLines();
        $curlOptions[CURLOPT_HEADERFUNCTION] = static function ($curl, string $line) use (&$headers): int {
            $parts = explode(':', $line, 2);

            if (2 === count($parts)) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }

            return strlen($line);
        };

        curl_setopt_array($curl, $curlOptions);
        $body = curl_exec($curl);
        $errno = curl_errno($curl);

        if (0 !== $errno || ! is_string($body)) {
            throw self::errorFor($errno, curl_error($curl), $request);
        }

        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        /** @var array<string, string> $headers */
        return new Response($status, $headers, $body, $request->endpoint(), $request->apiName());
    }

    /**
     * Connection error without the request URL (it can contain personal data in the query string).
     */
    public static function errorFor(int $errno, string $error, Request $request): ConnectionError
    {
        $error = str_replace($request->url(), $request->endpoint(), $error);
        $message = sprintf(
            '%s API request to %s failed without response (cURL error %d: %s)',
            $request->apiName(),
            $request->endpoint(),
            $errno,
            mb_substr(trim($error), 0, 200)
        );

        $class = self::CURLE_OPERATION_TIMEDOUT === $errno ? TimeoutError::class : ConnectionError::class;

        return new $class($message, $request->apiName(), $request->endpoint());
    }
}
