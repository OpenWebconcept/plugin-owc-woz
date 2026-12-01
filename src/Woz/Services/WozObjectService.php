<?php

declare(strict_types=1);

namespace OWC\Woz\Services;

use InvalidArgumentException;
use OWC\Woz\GravityForms\GravityFormsSettings;
use OWC\Woz\Http\Endpoints\BrkSearchResult;
use OWC\Woz\Http\Endpoints\SearchKadastraalOnroerendeZaken;
use OWC\Woz\Http\Endpoints\SearchWozObjects;
use OWC\Woz\Http\Endpoints\WozSearchQuery;
use OWC\Woz\Http\Errors\RequestError;
use OWC\Woz\Http\Errors\RequestsDisabledError;
use OWC\Woz\Identity\Identity;
use OWC\Woz\Identity\IdentityResolver;
use OWC\Woz\Models\WozObject;
use OWC\Woz\Prefill\PrefillGateway;
use OWC\Woz\Prefill\ResidentialAddress;
use OWC\Woz\Traits\Logger;
use Throwable;

/**
 * Retrieves the WOZ objects of the logged-in user.
 *
 * - eHerkenning: all objects of the KvK number.
 * - DigiD: objects found via the citizen's cadastral parcels (BRK) and via the residential address (Prefill),
 *   merged and deduplicated. When one source fails the result is marked partial.
 *
 * Never throws. RequestErrors are already logged by the HTTP client and are not logged again here.
 */
class WozObjectService
{
    use Logger;

    public const DEFAULT_MAX_ADDRESSES = 25;

    private ?Result $result = null;

    public function __construct(
        private IdentityResolver $resolver,
        private SearchWozObjects $search,
        private SearchKadastraalOnroerendeZaken $brk,
        private CacheService $cache,
        private PrefillGateway $prefill,
        private GravityFormsSettings $settings,
    ) {
    }

    /**
     * Memoized per request.
     */
    public function getResult(): Result
    {
        return $this->result ??= $this->buildResult();
    }

    private function buildResult(): Result
    {
        try {
            $identity = $this->resolver->resolve();
        } catch (Throwable $e) {
            $this->logException($e, ['route' => 'identity']);

            return Result::error();
        }

        if (null === $identity) {
            return Result::unauthenticated();
        }

        $cached = $this->cache->get($identity->type(), $identity->value());

        if (null !== $cached) {
            return Result::fromObjects($this->objectsFromArrays($cached), $identity->type());
        }

        try {
            $result = $identity->isKvk() ? $this->forKvk($identity) : $this->forBsn($identity);
        } catch (RequestsDisabledError) {
            return Result::unavailable();
        } catch (RequestError) {
            return Result::error();
        } catch (Throwable $e) {
            $this->logException($e, ['endpoint' => SearchWozObjects::PATH, 'route' => $identity->type()]);

            return Result::error();
        }

        if (in_array($result->status(), [Result::STATUS_OK, Result::STATUS_EMPTY], true) && ! $result->isPartial()) {
            $this->cache->set(
                $identity->type(),
                $identity->value(),
                array_map(static fn (WozObject $object): array => $object->toArray(), $result->objects())
            );
        }

        return $result;
    }

    private function forKvk(Identity $identity): Result
    {
        $raw = $this->search->search(WozSearchQuery::forKvk($identity->value()));

        return Result::fromObjects($this->objectsFromArrays($raw), Identity::TYPE_KVK);
    }

    /**
     * @throws RequestsDisabledError
     */
    private function forBsn(Identity $identity): Result
    {
        $brkOn = $this->settings->isBrkConfigured();
        $prefillOn = $this->prefill->isAvailable();

        if (! $brkOn && ! $prefillOn) {
            $this->logInfo('WOZ DigiD route has no source', ['brk' => false, 'prefill' => $this->prefill->unavailableReason()]);

            return Result::unavailable();
        }

        $run = new DigiDRun();

        if ($brkOn) {
            $this->collectFromBrk($identity->value(), $run);
        }

        if ($prefillOn) {
            $address = $this->prefill->residentialAddress($identity->value());

            if (null === $address && ! $brkOn) {
                return Result::unavailable();
            }

            if (null !== $address) {
                $this->collectFromAddress($address, $run);
            }
        }

        $this->logInfo('WOZ DigiD route completed', [
            'brk' => $brkOn,
            'woonadres' => $prefillOn,
            'brk_zaken' => $run->brkZaken,
            'brk_zaken_zonder_adres' => $run->brkZakenWithoutAddress,
            'woz_calls' => $run->wozCalls,
            'filtered_kadastraal' => $run->filteredKadastraal,
            'objects' => count($run->objects),
            'partial' => $run->partial,
        ]);

        return Result::fromObjects(array_values($run->objects), Identity::TYPE_BSN, $run->partial);
    }

    /**
     * @throws RequestsDisabledError
     */
    private function collectFromBrk(string $bsn, DigiDRun $run): void
    {
        $brkResult = $this->sourceCall($run, 'brk', fn (): BrkSearchResult => $this->brk->search($bsn));

        if (! $brkResult instanceof BrkSearchResult) {
            return;
        }

        $run->brkZaken = count($brkResult->zaken());
        $run->brkZakenWithoutAddress = $brkResult->zakenWithoutAddress();
        $run->partial = $run->partial || $brkResult->truncated();

        $ids = $brkResult->nummeraanduidingIdentificaties();
        $max = $this->maxAddresses();

        if (count($ids) > $max) {
            $this->logWarning('BRK route limited to the maximum number of addresses', ['addresses' => count($ids), 'max' => $max]);
            $ids = array_slice($ids, 0, $max);
            $run->partial = true;
        }

        $kadastraleIdentificaties = $brkResult->kadastraleIdentificaties();
        $crossCheck = (bool) apply_filters('owcwoz::brk/match-kadastraal', true);

        foreach ($ids as $id) {
            $raw = $this->searchNummeraanduiding($id, $run);

            foreach ($this->objectsFromArrays($raw ?? []) as $object) {
                if ($crossCheck && $object->hasKadastraleGegevens() && ! $object->belongsToAnyKadastraleZaak($kadastraleIdentificaties)) {
                    $run->filteredKadastraal++;

                    continue;
                }

                $run->add($object);
            }
        }
    }

    /**
     * Objects at the residential address are always shown (a tenant has no BRK right on them).
     *
     * @throws RequestsDisabledError
     */
    private function collectFromAddress(ResidentialAddress $address, DigiDRun $run): void
    {
        $query = $this->addressQuery($address);

        if (null === $query) {
            return;
        }

        if (WozSearchQuery::ROUTE_NUMMERAANDUIDING === $query->route()) {
            $raw = $this->searchNummeraanduiding($address->nummeraanduidingIdentificatie, $run);
        } else {
            $raw = $this->sourceCall($run, WozSearchQuery::ROUTE_ADDRESS, function () use ($query, $run): array {
                $run->wozCalls++;

                return $this->search->search($query);
            });
        }

        foreach ($this->objectsFromArrays(is_array($raw) ? $raw : []) as $object) {
            $run->add($object);
        }
    }

    /**
     * WOZ search by nummeraanduiding, at most once per run.
     *
     * @return list<array<mixed>>|null Null when the search failed.
     *
     * @throws RequestsDisabledError
     */
    private function searchNummeraanduiding(string $id, DigiDRun $run): ?array
    {
        if (! array_key_exists($id, $run->searched)) {
            $raw = $this->sourceCall($run, WozSearchQuery::ROUTE_NUMMERAANDUIDING, function () use ($id, $run): array {
                $run->wozCalls++;

                return $this->search->search(WozSearchQuery::forNummeraanduiding($id));
            });

            $run->searched[$id] = is_array($raw) ? $raw : null;
        }

        return $run->searched[$id];
    }

    private function addressQuery(ResidentialAddress $address): ?WozSearchQuery
    {
        if ($address->hasNummeraanduiding()) {
            return WozSearchQuery::forNummeraanduiding($address->nummeraanduidingIdentificatie);
        }

        if (! $address->hasPostcodeHuisnummer() || null === $address->huisnummer) {
            return null;
        }

        try {
            return WozSearchQuery::forAddress($address->postcode, $address->huisnummer, $address->huisletter, $address->huisnummertoevoeging);
        } catch (InvalidArgumentException $e) {
            $this->logException($e, ['endpoint' => SearchWozObjects::PATH, 'route' => WozSearchQuery::ROUTE_ADDRESS]);

            return null;
        }
    }

    /**
     * Runs one call of a DigiD source. A failure marks the run partial instead of failing the whole route.
     *
     * @template T
     *
     * @param callable(): T $call
     *
     * @return T|null
     *
     * @throws RequestsDisabledError Maintenance mode applies to the whole request.
     */
    private function sourceCall(DigiDRun $run, string $route, callable $call): mixed
    {
        try {
            return $call();
        } catch (RequestsDisabledError $e) {
            throw $e;
        } catch (RequestError) {
            // Already logged by the HTTP client.
            $run->partial = true;
        } catch (Throwable $e) {
            $this->logException($e, ['route' => $route]);
            $run->partial = true;
        }

        return null;
    }

    /**
     * @param array<mixed> $items
     *
     * @return list<WozObject>
     */
    private function objectsFromArrays(array $items): array
    {
        $objects = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $object = WozObject::fromArray($item);

            if ($object->isValid()) {
                $objects[] = $object;
            }
        }

        return $objects;
    }

    private function maxAddresses(): int
    {
        $max = apply_filters('owcwoz::brk/max-addresses', self::DEFAULT_MAX_ADDRESSES);

        return is_int($max) && 0 < $max ? $max : self::DEFAULT_MAX_ADDRESSES;
    }
}
