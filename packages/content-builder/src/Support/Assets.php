<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Support;

use Zavyn\Core\Support\Asset;

final class Assets
{
    public static function url(string $relative, ?string $fallbackVersion = null): string
    {
        $fallbackVersion = $fallbackVersion ?? (string) \ZAVYN_CONTENT_BUILDER_VERSION;

        return Asset::url(
            (string) \ZAVYN_CONTENT_BUILDER_URL,
            (string) \ZAVYN_CONTENT_BUILDER_DIR,
            $relative,
            $fallbackVersion
        );
    }

    public static function exists(string $relative): bool
    {
        $relative = ltrim($relative, '/');
        $path = rtrim((string) \ZAVYN_CONTENT_BUILDER_DIR, '/') . '/' . $relative;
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
