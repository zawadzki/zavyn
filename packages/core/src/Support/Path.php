<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

final class Path
{
    /**
     * Absolute path to Bedrock
     * Falls back to ABSPATH for
     * non-Bedrock installs.
     */
    public static function root(): string
    {
        if (defined('ZAVYN_ROOT_DIR') && is_string(ZAVYN_ROOT_DIR) && ZAVYN_ROOT_DIR !== '') {
            return rtrim(ZAVYN_ROOT_DIR, '/');
        }

        $abs = rtrim(ABSPATH, '/');
        if (str_ends_with($abs, '/web/wp')) {
            return dirname($abs, 2);
        }

        return $abs;
    }

    public static function vendorAutoload(): string
    {
        return self::root() . '/vendor/autoload.php';
    }

    public static function web(): string
    {
        $web = self::root() . '/web';
        return is_dir($web) ? $web : self::root();
    }

    public static function app(): string
    {
        $app = self::web() . '/app';
        return is_dir($app) ? $app : self::web();
    }
}
