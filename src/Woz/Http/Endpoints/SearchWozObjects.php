<?php

declare(strict_types=1);

namespace OWC\Woz\Http\Endpoints;

use OWC\Woz\Http\ClientInterface;
use OWC\Woz\Http\Errors\RequestError;
use OWC\Woz\Traits\Logger;
use UnexpectedValueException;

/**
 * GET /wozobjecten with all pages. The page number is increased locally; the _links.next URL is never
 * followed, so the client certificate is never sent to a host named in a response.
 */
final class SearchWozObjects
{
    use Logger;

    public const PATH = 'wozobjecten';
    public const PAGE_SIZE = 100;
    public const DEFAULT_MAX_PAGES = 50;
    public const DEFAULT_FIELDS = 'identificatie,aanduiding,waarden,kadastraalOnroerendeZaken';

    public function __construct(private ClientInterface $client)
    {
    }

    /**
     * @return list<array<mixed>> Raw WOZ objects, unique by identificatie (first one kept).
     *
     * @throws RequestError Not caught here; the service maps it to a result.
     * @throws UnexpectedValueException When _embedded.wozObjecten is present but not a list.
     */
    public function search(WozSearchQuery $query): array
    {
        $maxPages = $this->maxPages();
        $fields = $this->fields();
        $objects = [];
        $page = 0;

        do {
            $page++;
            $parameters = $query->toQuery() + ['page' => $page, 'pageSize' => self::PAGE_SIZE];

            if ('' !== $fields) {
                $parameters['fields'] = $fields;
            }

            $body = $this->client->get(self::PATH, $parameters)->json();
            $pageObjects = $this->objectsFrom($body);

            foreach ($pageObjects as $object) {
                $id = is_string($object['identificatie'] ?? null) ? $object['identificatie'] : '';

                if ('' === $id || ! isset($objects[$id])) {
                    $objects['' === $id ? 'no-id-' . count($objects) : $id] = $object;
                }
            }

            $hasNext = $this->hasNextPage($body) && [] !== $pageObjects;
        } while ($hasNext && $page < $maxPages);

        if ($hasNext) {
            $this->logWarning('WOZ search stopped at the maximum number of pages', ['pages' => $page, 'route' => $query->route()]);
        }

        return array_values($objects);
    }

    /**
     * @param array<mixed> $body
     *
     * @return list<array<mixed>>
     */
    private function objectsFrom(array $body): array
    {
        $embedded = $body['_embedded'] ?? null;

        if (! is_array($embedded) || ! array_key_exists('wozObjecten', $embedded)) {
            return [];
        }

        if (! is_array($embedded['wozObjecten']) || ! array_is_list($embedded['wozObjecten'])) {
            throw new UnexpectedValueException('WOZ search response contains an invalid wozObjecten collection.');
        }

        return array_values(array_filter($embedded['wozObjecten'], 'is_array'));
    }

    /**
     * @param array<mixed> $body
     */
    private function hasNextPage(array $body): bool
    {
        $links = is_array($body['_links'] ?? null) ? $body['_links'] : [];
        $next = is_array($links['next'] ?? null) ? $links['next'] : [];

        return is_string($next['href'] ?? null) && '' !== $next['href'];
    }

    private function maxPages(): int
    {
        $maxPages = apply_filters('owcwoz::search/max-pages', self::DEFAULT_MAX_PAGES);

        return is_int($maxPages) && 0 < $maxPages ? $maxPages : self::DEFAULT_MAX_PAGES;
    }

    private function fields(): string
    {
        $fields = apply_filters('owcwoz::search/fields', self::DEFAULT_FIELDS);

        return is_string($fields) ? trim($fields) : self::DEFAULT_FIELDS;
    }
}
