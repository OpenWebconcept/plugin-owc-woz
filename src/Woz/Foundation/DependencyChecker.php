<?php

declare(strict_types=1);

namespace OWC\Woz\Foundation;

/**
 * Checks whether required plugins (with version) and classes are available.
 */
final class DependencyChecker
{
    /**
     * @var list<array{label: string, message: string}>
     */
    private array $failed = [];

    private bool $checked = false;

    /**
     * @param array<mixed> $dependencies
     */
    public function __construct(private array $dependencies)
    {
    }

    public function failed(): bool
    {
        if (! $this->checked) {
            $this->checked = true;

            foreach ($this->dependencies as $dependency) {
                if (! is_array($dependency)) {
                    continue;
                }

                match ($dependency['type'] ?? '') {
                    'class' => $this->checkClass($dependency),
                    'plugin' => $this->checkPlugin($dependency),
                    default => null,
                };
            }
        }

        return [] !== $this->failed;
    }

    /**
     * Shows an admin notice listing the failed dependencies.
     */
    public function notify(): void
    {
        add_action('admin_notices', function (): void {
            echo $this->renderNotice(); // Escaped in renderNotice().
        });
    }

    public function renderNotice(): string
    {
        $items = '';

        foreach ($this->failed as $dependency) {
            $items .= sprintf('<li>%s (%s)</li>', esc_html($dependency['label']), esc_html($dependency['message']));
        }

        return sprintf(
            '<div class="notice notice-error"><p>%s</p><ol>%s</ol></div>',
            esc_html(sprintf(__('De volgende onderdelen zijn nodig voor de plugin %s:', 'owc-woz'), OWC_WOZ_PLUGIN_NAME)),
            $items
        );
    }

    /**
     * @param array<mixed> $dependency
     */
    private function checkClass(array $dependency): void
    {
        $name = is_string($dependency['name'] ?? null) ? $dependency['name'] : '';

        if ('' === $name || ! class_exists($name)) {
            $this->markFailed($dependency, sprintf(__('Klasse %s bestaat niet', 'owc-woz'), $name));
        }
    }

    /**
     * @param array<mixed> $dependency
     */
    private function checkPlugin(array $dependency): void
    {
        $file = is_string($dependency['file'] ?? null) ? $dependency['file'] : '';

        if (! function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if ('' === $file || ! is_plugin_active($file)) {
            $this->markFailed($dependency, __('Niet actief', 'owc-woz'));

            return;
        }

        $requirement = is_string($dependency['version'] ?? null) ? $dependency['version'] : '';

        if ('' === $requirement) {
            return;
        }

        [$operator, $version] = $this->parseRequirement($requirement);

        if (! version_compare($this->installedVersion($file), $version, $operator)) {
            $this->markFailed($dependency, sprintf(__('Minimale versie: %s', 'owc-woz'), $version));
        }
    }

    /**
     * @return array{0: '<'|'<='|'=='|'>'|'>='|'!=', 1: string}
     */
    private function parseRequirement(string $requirement): array
    {
        if (1 === preg_match('/^\s*(>=|<=|==|!=|>|<|=)?\s*(.+)$/', $requirement, $matches)) {
            $operator = match ($matches[1]) {
                '>' => '>',
                '<' => '<',
                '<=' => '<=',
                '=', '==' => '==',
                '!=' => '!=',
                default => '>=',
            };

            return [$operator, trim($matches[2])];
        }

        return ['>=', trim($requirement)];
    }

    private function installedVersion(string $file): string
    {
        $path = WP_PLUGIN_DIR . '/' . $file;
        $contents = is_readable($path) ? file_get_contents($path, false, null, 0, 8192) : false;

        if (is_string($contents) && 1 === preg_match('/^[ \t\/*#@]*Version:\s*(\S+)/mi', $contents, $matches)) {
            return $matches[1];
        }

        return '0.0.0';
    }

    /**
     * @param array<mixed> $dependency
     */
    private function markFailed(array $dependency, string $defaultMessage): void
    {
        $this->failed[] = [
            'label' => is_string($dependency['label'] ?? null) ? $dependency['label'] : '',
            'message' => is_string($dependency['message'] ?? null) ? $dependency['message'] : $defaultMessage,
        ];
    }
}
