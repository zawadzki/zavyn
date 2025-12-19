<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Support;

use Zavyn\AdminTheme\Package;
use Zavyn\Core\Support\Asset;

final class Assets
{
    public static function url(string $relative, ?string $fallbackVersion = null): string
    {
        $fallbackVersion ??= Package::version();

        $baseUrl = Package::url();
        $baseDir = Package::dir();

        if ($baseUrl === '' || $baseDir === '') {
            return ltrim($relative, '/');
        }

        return Asset::url($baseUrl, $baseDir, $relative, (string) $fallbackVersion);
    }

    public static function exists(string $relative): bool
    {
        $relative = ltrim($relative, '/');

        $baseDir = Package::dir();
        if ($baseDir === '') {
            return false;
        }

        $path = rtrim($baseDir, '/') . '/' . $relative;
        return is_file($path);
    }

    public static function enqueueScript(string $handle, string $relative, array $deps = [], bool $inFooter = true): void
    {
        wp_enqueue_script($handle, self::url($relative), $deps, null, $inFooter);
    }

    public static function enqueueStyle(string $handle, string $relative, array $deps = [], string $media = 'all'): void
    {
        wp_enqueue_style($handle, self::url($relative), $deps, null, $media);
    }
}
