<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;
use Zavyn\AdminTheme\Settings\AccentSettings;
use Zavyn\AdminTheme\Support\AccentCssVars;

final class Plugin
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        Setup::register();

        AccentSettings::register();
        AccentCssVars::register();
    }
}
