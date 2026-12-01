<?php

declare(strict_types=1);

namespace OWC\Woz;

/**
 * Fallback PSR-4 autoloader for installations without Composer autoloading in the plugin directory.
 */
final class Autoloader
{
    private const PREFIX = 'OWC\\Woz\\';

    public function __construct()
    {
        spl_autoload_register(function (string $className): void {
            if (0 !== strpos($className, self::PREFIX)) {
                return;
            }

            $relative = substr($className, strlen(self::PREFIX));
            $file = __DIR__ . '/src/Woz/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });

        require_once __DIR__ . '/src/Woz/Foundation/Helpers.php';
    }
}
