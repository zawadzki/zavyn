<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

final class Package
{
    public const KEY               = 'admin-theme';
    public const ID                = 'admin-theme';
    public const TD                = 'zavyn-admin-theme';
    public const OPTION            = 'zavyn_admin_theme';
    public const GROUP_SLUG        = 'zavyn_admin_theme';
    public const PAGE_SLUG         = 'zavyn';
    public const SECTION_ID        = 'zavyn_admin_theme_section';
    private const FALLBACK_VERSION = '1.0.0-rc.1';

    public const DEFAULTS = [
        'accent'               => '#9999d7',
        'accent_filter'        => 'brightness(0) saturate(100%) invert(69%) sepia(24%) saturate(544%) hue-rotate(202deg) brightness(86%) contrast(96%)',
        'latte_accent'         => '#8b8bce',
        'latte_accent_filter'  => 'brightness(0) saturate(100%) invert(68%) sepia(7%) saturate(2242%) hue-rotate(201deg) brightness(83%) contrast(95%)',
        'login_logo_id'        => 0,
        'default_avatar_id'    => 0,
        'default_avatar_force' => 0,
        'default_admin_footer' => '',
        'white_label'          => 0,
        'white_label_name'     => '',
        'simplified_menu_roles' => '', // comma-separated role slugs (Agency)
    ];

    public static function dir(): string
    {
        if (defined('ZAVYN_ADMIN_THEME_DIR')) {
            return (string) ZAVYN_ADMIN_THEME_DIR;
        }

        return dirname(__DIR__);
    }

    public static function url(): string
    {
        if (defined('ZAVYN_ADMIN_THEME_URL')) {
            return rtrim((string) ZAVYN_ADMIN_THEME_URL, '/');
        }

        return '';
    }

    public static function file(): string
    {
        if (defined('ZAVYN_ADMIN_THEME_FILE')) {
            return (string) ZAVYN_ADMIN_THEME_FILE;
        }

        return '';
    }

    public static function version(): string
    {
        if (defined('ZAVYN_ADMIN_THEME_VERSION')) {
            return (string) ZAVYN_ADMIN_THEME_VERSION;
        }

        return self::FALLBACK_VERSION;
    }
}
