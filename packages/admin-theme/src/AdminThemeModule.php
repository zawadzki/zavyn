<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Services\Features;
use Zavyn\AdminTheme\Settings\AdminThemeSettings;
use Zavyn\AdminTheme\Support\AccentCssVars;

final class AdminThemeModule implements ZavynModule
{
    public static function register(): void
    {
        // Expose feature defaults to Core
        add_filter('zavyn/features/defaults', [self::class, 'registerFeatureDefaults'], 10, 1);

        if (!Features::enabled('admin_theme_enabled', true)) {
            return;
        }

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

    /** @param array<string,mixed> $defaults @return array<string,mixed> */
    public static function registerFeatureDefaults(array $defaults): array
    {
        $mine = [
            'admin_theme_enabled'        => true,
            'admin_theme_login_branding' => true,
            'admin_theme_custom_accent'  => true,
        ];

        return $defaults + $mine;
    }
}
