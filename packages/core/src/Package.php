<?php
declare(strict_types=1);

namespace Zavyn\Core;

final class Package
{
    public const TD          = 'zavyn-core';
    public const OPTION      = 'zavyn_core';
    public const PARENT_SLUG = 'zavyn';

    public static function dir(): string
    {
        return defined('ZAVYN_CORE_DIR') ? (string) ZAVYN_CORE_DIR : dirname(__DIR__);
    }

    public static function url(): string
    {
        return defined('ZAVYN_CORE_URL') ? rtrim((string) ZAVYN_CORE_URL, '/') : '';
    }

    public static function file(): string
    {
        return defined('ZAVYN_CORE_FILE') ? (string) ZAVYN_CORE_FILE : '';
    }

    public static function version(): string
    {
        return defined('ZAVYN_CORE_VERSION') ? (string) ZAVYN_CORE_VERSION : '0.1.4';
    }

    /**
     * Installed Zavyn plugins: the ones whose folder has a zavyn.manifest.php.
     *
     * @return array<string,array<string,string>> plugin file => header data
     */
    public static function plugins(): array
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return array_filter(
            get_plugins(),
            static fn(string $file): bool => dirname($file) !== '.' && is_readable(WP_PLUGIN_DIR . '/' . dirname($file) . '/zavyn.manifest.php'),
            ARRAY_FILTER_USE_KEY
        );
    }
}
