<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

final class Asset
{
    public static function url(string $baseUrl, string $baseDir, string $relative, string $fallbackVersion = '1'): string
    {
        $relative = ltrim($relative, '/');
        $url  = rtrim($baseUrl, '/') . '/' . $relative;
        $path = rtrim($baseDir, '/') . '/' . $relative;

        $ver = is_file($path) ? (string) filemtime($path) : $fallbackVersion;

        return add_query_arg('ver', $ver, $url);
    }
}
