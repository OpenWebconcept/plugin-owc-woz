<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Stubs\Legacy;

/**
 * Controls the stubbed legacy Yard DigiD/eHerkenning helper functions (see yard-helpers.php).
 */
final class LegacyYardStub
{
    /** @var (callable(): mixed)|null */
    public static $session = null;

    /** @var (callable(string): mixed)|null */
    public static $decrypt = null;

    public static function reset(): void
    {
        self::$session = null;
        self::$decrypt = null;
    }

    public static function session(): mixed
    {
        return null === self::$session ? null : (self::$session)();
    }

    public static function decrypt(string $value): mixed
    {
        return null === self::$decrypt ? $value : (self::$decrypt)($value);
    }
}
