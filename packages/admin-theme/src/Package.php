<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

final class Package
{
    public const VERSION = '0.1.0';
    public const TD         = 'zavyn-admin-theme';
    public const OPTION     = 'zavyn_admin_theme';
    public const GROUP_SLUG = 'zavyn_admin_theme';
    public const PAGE_SLUG  = 'zavyn';
    public const SECTION_ID = 'zavyn_admin_theme_section';

    public const DEFAULTS = [
        'accent'             => '#9999d7',
        'accent_filter'      => 'brightness(0) saturate(100%) invert(69%) sepia(24%) saturate(544%) hue-rotate(202deg) brightness(86%) contrast(96%)',
        'latte_accent'       => '#8b8bce',
        'latte_accent_filter'=> 'brightness(0) saturate(100%) invert(68%) sepia(7%) saturate(2242%) hue-rotate(201deg) brightness(83%) contrast(95%)',
        'login_logo_id'      => 0,
    ];
}
