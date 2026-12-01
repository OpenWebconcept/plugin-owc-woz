<?php

declare(strict_types=1);

namespace OWC\Woz\Foundation;

/**
 * Configuration repository built from the PHP files in a directory (one top-level node per file).
 */
final class Config
{
    /**
     * @var array<string, mixed>
     */
    private array $items = [];

    /**
     * @var list<string>
     */
    private array $protectedNodes = [];

    /**
     * @param list<string> $excludeFiles File names without extension to skip, e.g. ['container'].
     */
    public function __construct(string $path, array $excludeFiles = [])
    {
        $this->items = $this->scanDirectory($path, $excludeFiles);
    }

    /**
     * Get a value by dot notation; the full configuration when the key is empty.
     */
    public function get(string $key = '', mixed $default = null): mixed
    {
        if ('' === $key) {
            return $this->items;
        }

        $value = $this->items;

        foreach (explode('.', $key) as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * Set a value by dot notation, or several values at once. Protected nodes are never changed.
     *
     * @param string|array<string, mixed> $key
     */
    public function set(string|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            foreach ($key as $nestedKey => $nestedValue) {
                $this->set($nestedKey, $nestedValue);
            }

            return;
        }

        if ('' === $key || $this->isProtected($key)) {
            return;
        }

        $segments = explode('.', $key);
        $this->items = $this->setNested($this->items, $segments, $value);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * @param list<string> $nodes Top-level or nested keys that can no longer be changed with set().
     */
    public function setProtectedNodes(array $nodes): self
    {
        $this->protectedNodes = array_values(array_unique(array_merge($this->protectedNodes, $nodes)));

        return $this;
    }

    private function isProtected(string $key): bool
    {
        foreach ($this->protectedNodes as $node) {
            if ($key === $node || str_starts_with($key, $node . '.') || str_starts_with($node, $key . '.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<mixed> $items
     * @param list<string> $segments
     *
     * @return array<mixed>
     */
    private function setNested(array $items, array $segments, mixed $value): array
    {
        $segment = array_shift($segments);

        if (null === $segment) {
            return $items;
        }

        if ([] === $segments) {
            $items[$segment] = $value;

            return $items;
        }

        $child = $items[$segment] ?? [];
        $items[$segment] = $this->setNested(is_array($child) ? $child : [], $segments, $value);

        return $items;
    }

    /**
     * @param list<string> $excludeFiles
     *
     * @return array<string, mixed>
     */
    private function scanDirectory(string $path, array $excludeFiles): array
    {
        $files = glob(rtrim($path, '/') . '/*.php');

        if (false === $files) {
            return [];
        }

        sort($files);
        $items = [];

        foreach ($files as $file) {
            $name = basename($file, '.php');

            if (in_array($name, $excludeFiles, true)) {
                continue;
            }

            $items[$name] = require $file;
        }

        return $items;
    }
}
