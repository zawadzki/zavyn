<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

final class Package
{
    public const ID         = 'content-builder';
    public const TD         = 'zavyn-content-builder';
    public const VERSION    = '0.1.0';

    public const OPTION     = 'zavyn_content_builder';
    public const GROUP_SLUG = 'zavyn_content_builder';
    public const PAGE_SLUG  = 'zavyn';
    public const SECTION_ID = 'zavyn_content_builder';

    public const PLUGIN_BASENAME = 'zavyn-content-builder/zavyn-content-builder.php';

    public static function pluginFile(): string
    {
        $file = WP_PLUGIN_DIR . '/' . self::PLUGIN_BASENAME;
        return is_file($file) ? $file : '';
    }

    public static function pluginDir(): string
    {
        $file = self::pluginFile();
        return $file !== '' ? dirname($file) : '';
    }

    public static function pluginUrl(): string
    {
        $file = self::pluginFile();
        return $file !== '' ? rtrim(plugin_dir_url($file), '/') : '';
    }
}
