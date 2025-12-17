<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\AdminTheme\Settings\AdminThemeSettings;
use Zavyn\AdminTheme\Support\AccentCssVars;

final class Plugin
{
    public const OPTION = 'zavyn_admin_theme';

    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        self::register();
    }

    // Register WP hooks for this module
    private static function register(): void
    {
        Setup::register();
        AdminThemeSettings::register();
        AccentCssVars::register();
    }
}
