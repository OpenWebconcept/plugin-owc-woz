# OWC WOZ

## Beschrijving

Deze plugin toont de WOZ-gegevens van de ingelogde gebruiker — WOZ-object (adres), WOZ-waardepeildatum en WOZ-vastgestelde waarde — via de Haal Centraal WOZ-API van PinkRoccade iConnect.

- **eHerkenning:** alle WOZ-objecten op naam van de organisatie (KvK-nummer).
- **DigiD:** WOZ-objecten via de kadastrale zaken van de burger (BRK) en/of het woonadres uit de BRP (via de plugin Prefill Gravity Forms).

## Vereisten

- PHP 8.1 of hoger met de extensies `curl`, `json` en `openssl`
- WordPress 6.5 of hoger
- Gravity Forms 2.7 of hoger
- [`owc/idp-userdata`](https://github.com/OpenWebconcept/idp-userdata) en een DigiD- en/of eHerkenning-plugin die deze filters ondersteunt
- Een aansluiting op de iConnect API Manager (PKIO-certificaat, OIN, API-key)

## Installatie

### Composer

```sh
composer require plugin/owc-woz
```

`owc/idp-userdata` wordt geladen uit de VCS-repository `https://github.com/OpenWebconcept/idp-userdata.git`; neem deze repository ook op in de `composer.json` van het project.

### Handmatig

1. Plaats de plugin in `wp-content/plugins/owc-woz`.
2. Voer `composer install --no-dev` uit in de pluginmap.
3. Activeer de plugin.

## Gebruik

### Blok "WOZ-objecten overzicht"

Voeg het blok **WOZ-objecten overzicht** (`owc-woz/woz-objects-table`) toe aan een pagina; zoek in de blokinvoeger op "WOZ". Het blok heeft geen instellingen: welke gegevens worden getoond, volgt altijd uit de ingelogde sessie.

De tabel heeft drie kolommen:

| WOZ Object | WOZ Waardepeildatum | WOZ Vastgestelde Waarde |
|---|---|---|
| Voorbeeldstraat 12A-2, 1234 AB Voorbeeldstad | 1-1-2025 | € 310.000 |

- Per object wordt alleen de waarde met de meest recente waardepeildatum getoond. Zonder waarde staat er "—".
- Eigenaar- en gebruikersgegevens uit de API worden nooit getoond.
- Op schermen smaller dan 600 pixels worden de rijen onder elkaar getoond, met het kolomlabel voor elke waarde.
- In de editor toont het blok een voorbeeldtekst; er worden daar geen gegevens opgehaald.

In plaats van de tabel toont het blok een melding:

| Situatie | Melding |
|---|---|
| Niet ingelogd | Log in met DigiD of eHerkenning om uw WOZ-gegevens te bekijken. |
| Geen objecten (eHerkenning) | Er zijn geen WOZ-objecten gevonden op naam van de organisatie. |
| Geen objecten (DigiD) | Er zijn geen WOZ-objecten gevonden. |
| Verzoeken uitgeschakeld of DigiD-route niet beschikbaar | WOZ-gegevens zijn op dit moment niet beschikbaar. |
| Fout bij het ophalen | Uw WOZ-gegevens konden niet worden opgehaald. Probeer het later opnieuw. |
| Een DigiD-bron faalde, de andere leverde objecten (boven de tabel) | Mogelijk worden niet al uw WOZ-objecten getoond. Probeer het later opnieuw. |

De meldingen zijn aan te passen met de filters `owcwoz::result/message` en `owcwoz::result/partial-message`. De tabel gebruikt de opmaak van het standaard tabelblok (`figure.wp-block-table`), zodat de tabelstyling van het thema wordt toegepast. De plugin levert alleen een minimale terugvalstijl in `:where()` (zonder specificiteit, dus elke themaregel gaat voor), plus het rechts uitlijnen van de waardekolom en het stapelen van rijen op mobiel. Meldingen zijn te stylen met de klassen `owc-woz-objects-table__message--{status}` of de CSS-variabelen `--owc-woz-border-color` en `--owc-woz-message-*`. De stijlen worden alleen geladen op pagina's met het blok.

### eHerkenning

Bij eHerkenning zoekt de plugin op het KvK-nummer uit de sessie en toont alle WOZ-objecten van de organisatie (alle pagina's van de API, maximaal 50 × 100 objecten; zie `owcwoz::search/max-pages`).

Let op: bij een eenmanszaak of vof staan panden meestal op naam van de ondernemer als natuurlijk persoon. Die worden via het KvK-nummer niet gevonden; de bezoeker ziet dan "geen objecten op naam van de organisatie".

### DigiD

De WOZ-API kan niet zoeken op BSN. Bij DigiD gebruikt de plugin daarom twee bronnen, voegt de resultaten samen en toont elk WOZ-object één keer:

1. **BRK** (als *BRK gebruiken* aan staat): de plugin zoekt met het BSN de kadastrale zaken waarop de burger een zakelijk recht heeft (BRK Bevragen v2), en zoekt per adres van die zaken het WOZ-object op.
   - Als een WOZ-object kadastrale gegevens bevat, moet het bij een van de gevonden zaken horen (kruiscontrole; uit te zetten met `owcwoz::brk/match-kadastraal`).
   - Percelen zonder adres (bijvoorbeeld grond) worden niet getoond: de WOZ-API kan daar niet op zoeken.
   - Alle zakelijke rechten tellen mee: eigendom, maar ook bijvoorbeeld erfpacht en vruchtgebruik.
   - Per burger worden maximaal 25 adressen opgezocht (`owcwoz::brk/max-addresses`); bij meer is het resultaat onvolledig.
   - Vereist een aanmelding van de gemeente bij het Kadaster en een BRK-aansluiting via iConnect. Mogelijk kost elke BRK-bevraging geld; zet daarom de cache aan.
2. **Woonadres** (als de plugin Prefill Gravity Forms ≥ 3.0.0 actief is met het Gebruikersmodel aan): het WOZ-object op het BRP-woonadres, gezocht op de BAG-nummeraanduiding of anders op postcode + huisnummer (+ huisletter en toevoeging). Deze bron is nodig voor huurders, die geen kadastrale zaken hebben.

Faalt één bron terwijl de andere objecten oplevert, dan toont het blok die objecten met de melding dat de lijst mogelijk onvolledig is; zo'n resultaat wordt niet gecachet. Staat BRK uit en ontbreekt de prefill-plugin of het Gebruikersmodel, dan is de DigiD-route niet beschikbaar en krijgen beheerders een melding (uit te zetten met `owcwoz::notice/prefill-unavailable`).

### Cache

Resultaten worden een uur versleuteld (AES-256-GCM) opgeslagen als transient, per identiteit. Zet hiervoor een sleutel van minstens 32 tekens in `wp-config.php`:

```php
define('OWC_WOZ_CACHE_ENCRYPTION_KEY', '...'); // bijvoorbeeld de uitvoer van: openssl rand -hex 32
```

- Zonder (geldige) sleutel wordt niets gecachet.
- De naam van de transient is een HMAC-hash; het BSN of KvK-nummer is er niet uit af te leiden.
- Alleen volledige resultaten worden gecachet (objecten gevonden of aantoonbaar geen objecten), nooit fouten of onvolledige resultaten.
- De bewaartijd is aan te passen met `owcwoz::cache/ttl`; `0` zet de cache uit.

### Paginacaching

Pagina's met het blok tonen persoonsgegevens. De plugin stuurt daarom `nocache_headers()` mee en zet `DONOTCACHEPAGE` op pagina's met het blok; WordPress-cacheplugins die deze constante respecteren slaan de pagina dan niet op. Sluit deze pagina's ook uit in Varnish of een CDN, bijvoorbeeld door de `Cache-Control: no-cache, must-revalidate, max-age=0`-header te respecteren of de URL's expliciet uit te zonderen, en cache nooit pagina's van ingelogde (DigiD/eHerkenning-)sessies.

## Configuratie

Ga naar **Formulieren → Instellingen → OWC WOZ** (`/wp-admin/admin.php?page=gf_settings&subview=owc-woz`).

| Instelling | Toelichting |
|---|---|
| Verzoeken uitschakelen | Onderhoudsmodus: er gaan geen verzoeken naar de WOZ- en BRK-API; bezoekers zien dat de gegevens niet beschikbaar zijn. |
| Basis-URL WOZ-API | Bijvoorbeeld `https://lab.api.mijniconnect.nl/iconnect/apihcwoz/v1` (proeftuin). Alleen `https://`. |
| API-key WOZ-API | De `x-api-key` voor de WOZ-API, verstrekt door PinkRoccade. |
| OIN-nummer | Het OIN van de gemeente (20 cijfers); wordt als `x-origin-oin` meegestuurd naar de WOZ- en BRK-API. |
| BRK gebruiken | Zoekt bij DigiD ook WOZ-objecten via de kadastrale zaken van de burger. Vereist een aansluiting op HC BRK Bevragen v2 via iConnect en een aanmelding van de gemeente bij het Kadaster. |
| Basis-URL BRK-API | Bijvoorbeeld `https://lab.api.mijniconnect.nl/iconnect/apihcbrk/v2`. Verplicht als BRK aan staat. |
| API-key BRK-API | Eigen `x-api-key` voor de BRK-API (niet dezelfde als die van de WOZ-API). Verplicht als BRK aan staat. |
| Logging inschakelen | Logt fouten en API-statussen, alleen als `WP_DEBUG` aan staat, zonder persoonsgegevens. |

Bij het verwijderen van de plugin worden deze instellingen gewist.

## Certificaten

De verbinding met iConnect gebruikt mTLS met een PKIO-certificaat.

- Plaats de certificaten **buiten de webroot**, bijvoorbeeld in `storage/certificates` van het project (de standaardlocatie). Een andere map moet binnen de projectmap liggen.
- Op een multisite staan de certificaten in een submap per site-ID, bijvoorbeeld `storage/certificates/3`.
- De keuzelijsten tonen alleen `.crt`- en `.cer`-bestanden (publiek certificaat, CA-certificaat) en `.key`-bestanden (privésleutel). Zet een `.p12`-bestand eerst om, bijvoorbeeld met `openssl pkcs12`.
- Stel een **CA-certificaat** in; zonder CA-certificaat wordt het servercertificaat van iConnect niet gecontroleerd en toont de plugin een waarschuwing aan beheerders.
- BRP (Prefill Gravity Forms), WOZ en BRK kunnen hetzelfde certificaatbestand gebruiken. Werk bij vervanging van het certificaat beide plugins bij.

## Ontwikkeling

```sh
composer install
composer verify   # php-cs-fixer (controle), PHPStan en PHPUnit
npm ci && npm run build
```

### Testidentiteit

Alleen op een lokale of ontwikkelomgeving (`WP_ENVIRONMENT_TYPE` is `local` of `development`) kan een ingelogde gebruiker worden gesimuleerd met een omgevingsvariabele, bijvoorbeeld in `.env`:

```sh
OWC_WOZ_FAKE_KVK=12345678     # eHerkenning, 8 cijfers
OWC_WOZ_FAKE_BSN=999990019    # DigiD, gebruik alleen test-BSN's
```

Een geldige `OWC_WOZ_FAKE_KVK` gaat voor op `OWC_WOZ_FAKE_BSN` en op echte sessies. Op andere omgevingen, zoals `staging` en `production`, worden deze variabelen genegeerd.

## Hooks

| Hook | Type | Argumenten | Standaard / toelichting |
|---|---|---|---|
| `owcwoz::brk/fields` | filter | `string $fields` | `identificatie,type,adressen`; `''` laat de `fields`-parameter weg. |
| `owcwoz::brk/match-kadastraal` | filter | `bool $enabled` | `true`: WOZ-objecten via BRK moeten bij een gevonden kadastrale zaak horen. |
| `owcwoz::brk/max-addresses` | filter | `int $max` | `25` adressen per burger. |
| `owcwoz::cache/ttl` | filter | `int $seconds` | `3600`; `0` zet de cache uit. |
| `owcwoz::exception/intercept` | action | `Throwable $exception`, `string $level` | Bij elke gelogde fout, ook als logging uit staat. |
| `owcwoz::http/handler_stack` | filter | `Stack $stack` | Handlers die foutstatussen omzetten naar exceptions (`unauthenticated`, `forbidden`, `notfound`, `badrequest`, `notacceptable`, `servererror`, `unexpected`, `jsonbody`). |
| `owcwoz::http/timeout` | filter | `int $seconds` | `10` (verbindingstime-out is maximaal 5 seconden). |
| `owcwoz::identity/resolved` | filter | `?Identity $identity` | Vervang of verwijder de gevonden identiteit. Een andere waarde dan `Identity` of `null` wordt genegeerd. |
| `owcwoz::logger/log_directory` | filter | `string $directory` | `OWC_WOZ_LOG_DIR` of `storage/logs` van het project. |
| `owcwoz::logger/rotating_file_handler_max_files` | filter | `int $maxFiles` | `7`. |
| `owcwoz::notice/prefill-unavailable` | filter | `bool $show` | `true`: toon beheerders een melding als de DigiD-route geen bron heeft. |
| `owcwoz::result/message` | filter | `string $message`, `string $status`, `?string $identityType` | De melding per status (zie *Gebruik*). |
| `owcwoz::result/partial-message` | filter | `string $message` | De melding boven een onvolledige tabel. |
| `owcwoz::search/fields` | filter | `string $fields` | `identificatie,aanduiding,waarden,kadastraalOnroerendeZaken`; gebruik `''` als iConnect de `fields`-parameter weigert. |
| `owcwoz::search/max-pages` | filter | `int $pages` | `50` pagina's van 100 objecten. |

## Privacy & logging

- Er wordt alleen gelogd als **Logging inschakelen** aan staat én `WP_DEBUG` op `true` staat.
- Het log is een roterend JSON-bestand `owc-woz-log-JJJJ-MM-DD.json` (standaard 7 bestanden) in `storage/logs` van het project (twee mappen boven de WordPress-root, buiten de webroot; zelfde basis als `storage/certificates`). Een andere map stel je in met `define('OWC_WOZ_LOG_DIR', '/pad/naar/logs');` of de filter `owcwoz::logger/log_directory`. De map moet bestaan en schrijfbaar zijn; anders wordt er niet gelogd. Kies nooit een map binnen de webroot.
- Elk logrecord gaat door een redactiestap: BSN, KvK-nummer, adresgegevens, identificaties, request- en response-bodies, headers, querystrings, API-keys en wachtwoorden worden vervangen door `[redacted]`. Gelogd worden onder meer API-naam, endpoint-pad, HTTP-status, probleemtitel en aantallen.
- Het blok toont nooit eigenaar-, gebruiker- of gerechtigdegegevens; die worden ook niet opgevraagd of gecachet. Het BSN gaat alleen in de request-body naar de BRK-API (nooit in een URL) en nooit naar de WOZ-API.
- De identiteit komt altijd uit de eigen sessie; er is geen URL- of blokparameter waarmee een ander BSN, KvK-nummer of adres kan worden opgevraagd.
- De action `owcwoz::exception/intercept` wordt bij elke gelogde fout aangeroepen, ook als logging uit staat (bijvoorbeeld voor Sentry).

## Licentie

[EUPL-1.2](LICENSE.md)
