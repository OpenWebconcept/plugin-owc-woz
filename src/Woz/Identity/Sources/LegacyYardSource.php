<?php

declare(strict_types=1);

namespace OWC\Woz\Identity\Sources;

use Throwable;

/**
 * Sessions of the older Yard DigiD and eHerkenning plugins.
 */
final class LegacyYardSource implements IdentitySourceInterface
{
    private const EHERKENNING_RESOLVE = 'Yard\eHerkenning\Foundation\Helpers\resolve';
    private const DIGID_RESOLVE = 'Yard\DigiD\Foundation\Helpers\resolve';
    private const DIGID_DECRYPT = 'Yard\DigiD\Foundation\Helpers\decrypt';

    public function kvk(): string
    {
        if (! function_exists(self::EHERKENNING_RESOLVE)) {
            return '';
        }

        try {
            $kvk = $this->segmentValue($this->call(self::EHERKENNING_RESOLVE, 'session'), 'eherkenning', 'kvk');
        } catch (Throwable) {
            return '';
        }

        return is_string($kvk) ? $kvk : '';
    }

    public function bsn(): string
    {
        if (! function_exists(self::DIGID_RESOLVE) || ! function_exists(self::DIGID_DECRYPT)) {
            return '';
        }

        try {
            $encrypted = $this->segmentValue($this->call(self::DIGID_RESOLVE, 'session'), 'digid', 'bsn');

            if (! is_string($encrypted) || '' === $encrypted) {
                return '';
            }

            $bsn = $this->call(self::DIGID_DECRYPT, $encrypted);
        } catch (Throwable) {
            return '';
        }

        return is_string($bsn) ? $bsn : '';
    }

    private function call(string $function, mixed ...$arguments): mixed
    {
        return is_callable($function) ? $function(...$arguments) : null;
    }

    /**
     * $session->getSegment($segment)->get($key), with type checks.
     */
    private function segmentValue(mixed $session, string $segment, string $key): mixed
    {
        if (! is_object($session) || ! method_exists($session, 'getSegment')) {
            return null;
        }

        $sessionSegment = $session->getSegment($segment);

        if (! is_object($sessionSegment) || ! method_exists($sessionSegment, 'get')) {
            return null;
        }

        return $sessionSegment->get($key);
    }
}
