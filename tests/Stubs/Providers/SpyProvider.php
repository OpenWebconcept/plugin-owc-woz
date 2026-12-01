<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Stubs\Providers;

use OWC\Woz\Foundation\ServiceProvider;

final class SpyProvider extends ServiceProvider
{
    /** @var list<string> */
    public static array $log = [];

    public function register(): void
    {
        self::$log[] = 'register';
    }

    public function boot(): void
    {
        self::$log[] = 'boot';
    }
}
