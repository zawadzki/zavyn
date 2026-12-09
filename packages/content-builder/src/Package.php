<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

final class Package
{
    public const KEY              = 'content-builder';
    public const ID               = 'content-builder';
    public const TD               = 'zavyn-content-builder';
    public const OPTION           = 'zavyn_content_builder';
    public const GROUP_SLUG       = 'zavyn_content_builder';
    public const PAGE_SLUG        = 'zavyn';
    public const SECTION_ID       = 'zavyn_content_builder';
    private const FALLBACK_VERSION = '1.0.0-rc.1';

    public const DEFAULTS = [
        'cb_enabled_post_types'   => [],
        'cb_layouts_by_post_type' => [],
        'cb_fields_by_post_type'  => [],
    ];

    public static function dir(): string
    {
        if (defined('ZAVYN_CONTENT_BUILDER_DIR')) {
            return (string) ZAVYN_CONTENT_BUILDER_DIR;
        }

        return dirname(__DIR__);
    }

    public static function url(): string
    {
        if (defined('ZAVYN_CONTENT_BUILDER_URL')) {
            return rtrim((string) ZAVYN_CONTENT_BUILDER_URL, '/');
        }

        return '';
    }

    public static function file(): string
    {
        if (defined('ZAVYN_CONTENT_BUILDER_FILE')) {
            return (string) ZAVYN_CONTENT_BUILDER_FILE;
        }

        return '';
    }

    public static function version(): string
    {
        if (defined('ZAVYN_CONTENT_BUILDER_VERSION')) {
            return (string) ZAVYN_CONTENT_BUILDER_VERSION;
        }

        return self::FALLBACK_VERSION;
    }
}
