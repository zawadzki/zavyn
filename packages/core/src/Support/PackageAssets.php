<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

abstract class PackageAssets
{
    abstract protected static function baseUrl(): string;
    abstract protected static function baseDir(): string;
    abstract protected static function fallbackVersion(): string;

    public static function url(string $relative, ?string $fallbackVersion = null): string
    {
        $relative = ltrim($relative, '/');

        $baseUrl = static::baseUrl();
        $baseDir = static::baseDir();

        if ($baseUrl === '' || $baseDir === '') {
            return $relative;
        }

        $fallbackVersion ??= static::fallbackVersion();

        return Asset::url($baseUrl, $baseDir, $relative, (string) $fallbackVersion);
    }

    public static function enqueueScript(
        string $handle,
        string $relative,
        array $deps = [],
        bool $inFooter = true,
        ?string $fallbackVersion = null
    ): void {
        wp_enqueue_script($handle, static::url($relative, $fallbackVersion), $deps, null, $inFooter);
    }

    public static function enqueueStyle(
        string $handle,
        string $relative,
        array $deps = [],
        string $media = 'all',
        ?string $fallbackVersion = null
    ): void {
        wp_enqueue_style($handle, static::url($relative, $fallbackVersion), $deps, null, $media);
    }
}
