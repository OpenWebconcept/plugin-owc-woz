<?php

declare(strict_types=1);

namespace OWC\Woz\Foundation\Helpers;

use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Foundation\View;

function app(): Plugin
{
    return Plugin::getInstance();
}

/**
 * Get an entry from the container; with parameters a new instance is made.
 *
 * @param array<string, mixed> $params
 */
function resolve(string $id, array $params = []): mixed
{
    $container = Plugin::getInstance()->getContainer();

    return [] === $params ? $container->get($id) : $container->make($id, $params);
}

/**
 * Get a config value by dot notation.
 */
function config(string $key = '', mixed $default = null): mixed
{
    $config = resolve('config');

    return $config instanceof \OWC\Woz\Foundation\Config ? $config->get($key, $default) : $default;
}

/**
 * Render a template from resources/views; empty string when it does not exist.
 *
 * @param array<string, mixed> $vars
 */
function view(string $template, array $vars = []): string
{
    $view = resolve(View::class);

    if (! $view instanceof View || ! $view->exists($template)) {
        return '';
    }

    return $view->render($template, $vars);
}

/**
 * Path inside the project storage directory (two levels above the WordPress root, e.g. Bedrock).
 */
function storage_path(string $path = ''): string
{
    return rtrim(\ABSPATH, '/') . '/../../storage/' . ltrim($path, '/');
}
