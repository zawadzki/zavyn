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
}
