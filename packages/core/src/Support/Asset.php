<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

final class Asset
{
    // Low-level helper: generate URL with ?ver=mtime (or fallback).
    public static function url(string $baseUrl, string $baseDir, string $relative, string $fallbackVersion = '1'): string
    {
        $relative = ltrim($relative, '/');
        $url  = rtrim($baseUrl, '/') . '/' . $relative;
        $path = rtrim($baseDir, '/') . '/' . $relative;

        $ver = is_file($path) ? (string) filemtime($path) : $fallbackVersion;

        return add_query_arg('ver', $ver, $url);
    }

    /**
     * Core assets URL helper (uses constants defined in zavyn-core.php or bootstrap).
     * Expect:
     *  - ZAVYN_CORE_URL (base url to core package root)
     *  - ZAVYN_CORE_DIR (absolute dir to core package root)
     */
    public static function core(string $relative, string $fallbackVersion = '1'): string
    {
        if (!defined('ZAVYN_CORE_URL') || !defined('ZAVYN_CORE_DIR')) {
            // return relative as-is to avoid fatal
            return ltrim($relative, '/');
        }

        return self::url((string) ZAVYN_CORE_URL, (string) ZAVYN_CORE_DIR, $relative, $fallbackVersion);
    }

    public static function enqueueCoreScript(
        string $handle,
        string $relative,
        array $deps = [],
        bool $inFooter = true,
        string $fallbackVersion = '1'
    ): void {
        wp_enqueue_script(
            $handle,
            self::core($relative, $fallbackVersion),
            $deps,
            null,
            $inFooter
        );
    }

    public static function enqueueCoreStyle(
        string $handle,
        string $relative,
        array $deps = [],
        string $media = 'all',
        string $fallbackVersion = '1'
    ): void {
        wp_enqueue_style(
            $handle,
            self::core($relative, $fallbackVersion),
            $deps,
            null,
            $media
        );
    }
}
