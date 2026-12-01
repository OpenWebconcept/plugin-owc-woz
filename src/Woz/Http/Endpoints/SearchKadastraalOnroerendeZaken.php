<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Endpoints;

use InvalidArgumentException;
use OWC\Woz\Http\ClientInterface;
use OWC\Woz\Http\Errors\RequestError;
use OWC\Woz\Models\KadastraalOnroerendeZaak;
use OWC\Woz\Traits\Logger;
use UnexpectedValueException;

/**
 * POST /kadastraalonroerendezaken (BRK Bevragen v2): the parcels on which a citizen holds a right in rem.
 * The BSN is only sent in the request body; it is never logged.
 */
final class SearchKadastraalOnroerendeZaken
{
    use Logger;

    public const PATH = 'kadastraalonroerendezaken';
    public const DEFAULT_FIELDS = 'identificatie,type,adressen';

    public function __construct(private ClientInterface $client)
    {
    }

    /**
     * @throws InvalidArgumentException When the BSN is not 9 digits (no request is sent).
     * @throws RequestError Not caught here; the service maps it.
     * @throws UnexpectedValueException When the collection in the response is invalid.
     */
    public function search(string $bsn): BrkSearchResult
    {
        if (1 !== preg_match('/^\d{9}$/', $bsn)) {
            throw new InvalidArgumentException('Invalid BSN.');
        }

        $body = ['burgerservicenummer' => $bsn];
        $fields = $this->fields();

        if ('' !== $fields) {
            $body['fields'] = $fields;
        }

        $response = $this->client->post(self::PATH, $body)->json();
        $zaken = [];

        foreach ($this->collection($response) as $data) {
            $zaak = KadastraalOnroerendeZaak::fromArray($data);

            if ($zaak->isValid() && ! isset($zaken[$zaak->identificatie])) {
                $zaken[$zaak->identificatie] = $zaak;
            }
        }

        $result = new BrkSearchResult(array_values($zaken), $this->hasNextPage($response));

        if ($result->truncated()) {
            $this->logWarning('BRK search returned more pages than requested', ['zaken' => count($result->zaken())]);
        }

        $this->logInfo('BRK search completed', [
            'zaken' => count($result->zaken()),
            'zaken_zonder_adres' => $result->zakenWithoutAddress(),
            'nummeraanduidingen' => count($result->nummeraanduidingIdentificaties()),
        ]);

        return $result;
    }

    /**
     * @param array<mixed> $response
     *
     * @return list<array<mixed>>
     */
    private function collection(array $response): array
    {
        $embedded = $response['_embedded'] ?? null;

        if (! is_array($embedded) || ! array_key_exists('kadastraalOnroerendeZaken', $embedded)) {
            return [];
        }

        $zaken = $embedded['kadastraalOnroerendeZaken'];

        if (! is_array($zaken) || ! array_is_list($zaken)) {
            throw new UnexpectedValueException('BRK search response contains an invalid kadastraalOnroerendeZaken collection.');
        }

        return array_values(array_filter($zaken, 'is_array'));
    }

    /**
     * @param array<mixed> $response
     */
    private function hasNextPage(array $response): bool
    {
        $links = is_array($response['_links'] ?? null) ? $response['_links'] : [];
        $next = is_array($links['next'] ?? null) ? $links['next'] : [];

        return is_string($next['href'] ?? null) && '' !== $next['href'];
    }

    private function fields(): string
    {
        $fields = apply_filters('owcwoz::brk/fields', self::DEFAULT_FIELDS);

        return is_string($fields) ? trim($fields) : self::DEFAULT_FIELDS;
    }
}
