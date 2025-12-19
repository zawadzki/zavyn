<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Support;

use Zavyn\ContentBuilder\Package;
use Zavyn\Core\Support\Asset;

final class Assets
{
    public static function url(string $relative): string
    {
        $relative = ltrim($relative, '/');

        $baseUrl = Package::pluginUrl();
        $baseDir = Package::pluginDir();

        if ($baseUrl === '' || $baseDir === '') {
            return $relative;
        }

        return Asset::url($baseUrl, $baseDir, $relative, Package::VERSION);
    }

    public static function enqueueScript(string $handle, string $relative, array $deps = [], bool $inFooter = true): void
    {
        wp_enqueue_script($handle, self::url($relative), $deps, null, $inFooter);
    }

    // For future use
    public static function enqueueStyle(string $handle, string $relative, array $deps = [], string $media = 'all'): void
    {
        wp_enqueue_style($handle, self::url($relative), $deps, null, $media);
    }
}
