<?php

declare(strict_types=1);

namespace OWC\Woz\Foundation;

use Throwable;

/**
 * Renders PHP templates from a single directory. Templates are responsible for escaping their own output.
 */
final class View
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? OWC_WOZ_ROOT_PATH . '/resources/views/', '/') . '/';
    }

    public function exists(string $template): bool
    {
        return null !== $this->resolvePath($template);
    }

    /**
     * @param array<string, mixed> $vars Made available as variables inside the template.
     *
     * @throws Throwable When the template throws; the output buffer level is restored first.
     */
    public function render(string $template, array $vars = []): string
    {
        $path = $this->resolvePath($template);

        if (null === $path) {
            return '';
        }

        $level = ob_get_level();
        ob_start();

        try {
            (static function (string $__template, array $__vars): void {
                extract($__vars, EXTR_SKIP);

                include $__template;
            })($path, $vars);

            return (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }
    }

    /**
     * Absolute path of an existing template inside the view directory, or null (prevents path traversal).
     */
    private function resolvePath(string $template): ?string
    {
        $base = realpath($this->directory);
        $path = realpath($this->directory . ltrim($template, '/'));

        if (false === $base || false === $path || ! is_file($path)) {
            return null;
        }

        return str_starts_with($path, $base . DIRECTORY_SEPARATOR) ? $path : null;
    }
}
