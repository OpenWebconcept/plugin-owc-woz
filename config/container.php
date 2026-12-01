<?php

declare(strict_types=1);

use OWC\Woz\Foundation\View;
use OWC\Woz\GravityForms\GravityFormsSettings;
use OWC\Woz\Http\ApiConfig;
use OWC\Woz\Http\Client;
use OWC\Woz\Http\ClientInterface;
use OWC\Woz\Http\Endpoints\SearchKadastraalOnroerendeZaken;
use OWC\Woz\Http\Transport\CurlTransport;
use OWC\Woz\Http\Transport\TransportInterface;
use OWC\Woz\Identity\IdentityResolver;
use OWC\Woz\Identity\Sources\IdpUserDataSource;
use OWC\Woz\Identity\Sources\LegacyYardSource;
use OWC\Woz\Logging\LoggerFactory;
use OWC\Woz\Services\EncryptionService;

/**
 * Container definitions. Keep these lazy: no WordPress calls (options, filters) at include time.
 */
return [
    View::class => DI\autowire(),
    GravityFormsSettings::class => DI\factory([GravityFormsSettings::class, 'make']),
    IdentityResolver::class => DI\factory(static fn (): IdentityResolver => new IdentityResolver([
        new IdpUserDataSource(),
        new LegacyYardSource(),
    ])),
    LoggerFactory::class => DI\autowire(),
    'logger' => DI\factory([LoggerFactory::class, 'create']),
    Psr\Log\LoggerInterface::class => DI\get('logger'),
    TransportInterface::class => DI\autowire(CurlTransport::class),
    SearchKadastraalOnroerendeZaken::class => DI\autowire()->constructorParameter('client', DI\get('http.client.brk')),
    EncryptionService::class => DI\autowire()->constructorParameter('key', null),
    ClientInterface::class => DI\factory(
        static fn (GravityFormsSettings $settings, TransportInterface $transport): Client => new Client(ApiConfig::woz($settings), $settings, $transport)
    ),
    'http.client.brk' => DI\factory(
        static fn (GravityFormsSettings $settings, TransportInterface $transport): Client => new Client(ApiConfig::brk($settings), $settings, $transport)
    ),
];
