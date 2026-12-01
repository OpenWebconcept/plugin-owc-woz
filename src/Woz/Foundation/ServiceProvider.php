<?php

declare(strict_types=1);

namespace OWC\Woz\Foundation;

abstract class ServiceProvider
{
    public function __construct(protected Plugin $plugin)
    {
    }

    /**
     * Register hooks and bindings. Called for all providers before any boot().
     */
    abstract public function register(): void;

    /**
     * Called after all providers have been registered.
     */
    public function boot(): void
    {
    }
}
