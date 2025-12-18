<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\AdminTheme\Settings\AdminThemeSettings;
use Zavyn\AdminTheme\Support\AccentCssVars;

final class AdminThemeModule implements ZavynModule
{
    public static function register(): void
    {
        // WP hooks
        Setup::register();

        // Settings + CSS vars
        AdminThemeSettings::register();
        AccentCssVars::register();
    }

    public static function boot(): void
    {
        // reserved
    }
}
