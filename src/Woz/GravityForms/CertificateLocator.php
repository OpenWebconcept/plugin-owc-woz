<?php

declare(strict_types=1);

namespace OWC\Woz\GravityForms;

use function OWC\Woz\Foundation\Helpers\storage_path;

/**
 * Finds certificate files in the configured certificate directory (per site on multisite).
 */
final class CertificateLocator
{
    public function __construct(private string $configuredRoot)
    {
    }

    /**
     * The configured directory when it is a readable directory inside the project root, else the default storage directory.
     */
    public function rootPath(): string
    {
        $fallback = storage_path('certificates');

        if ('' === $this->configuredRoot) {
            return $fallback;
        }

        $realPath = realpath($this->configuredRoot);
        $safeBase = realpath(\ABSPATH . '/../../');

        if (false === $realPath || false === $safeBase || ! str_starts_with($realPath, $safeBase . DIRECTORY_SEPARATOR)) {
            return $fallback;
        }

        return is_dir($realPath) && is_readable($realPath) ? $realPath : $fallback;
    }

    /**
     * Directory with the certificates of the current site.
     */
    public function location(): string
    {
        $root = $this->rootPath();

        return is_multisite() ? sprintf('%s/%d', $root, get_current_blog_id()) : $root;
    }

    /**
     * @return list<string>
     */
    public function publicCertificates(): array
    {
        return $this->find(['crt', 'cer']);
    }

    /**
     * @return list<string>
     */
    public function privateKeys(): array
    {
        return $this->find(['key']);
    }

    /**
     * Choices for a Gravity Forms select field, starting with "no certificate".
     *
     * @param list<string> $paths
     *
     * @return list<array{label: string, value: string}>
     */
    public static function choices(array $paths): array
    {
        $choices = [[
            'label' => __('Geen certificaat geselecteerd', 'owc-woz'),
            'value' => GravityFormsSettings::NO_CERTIFICATE,
        ]];

        foreach ($paths as $path) {
            $choices[] = ['label' => basename($path), 'value' => $path];
        }

        return $choices;
    }

    /**
     * GLOB_BRACE is not available on every platform, so each extension is globbed separately.
     *
     * @param list<string> $extensions
     *
     * @return list<string>
     */
    private function find(array $extensions): array
    {
        $location = $this->location();
        $files = [];

        foreach ($extensions as $extension) {
            $found = glob($location . '/*.' . $extension);
            $files = array_merge($files, false === $found ? [] : $found);
        }

        sort($files);

        return array_values(array_filter($files, 'is_file'));
    }
}
