<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Kernel;
use Zavyn\Core\Services\Features;
use Zavyn\AdminTheme\Settings\AdminThemeSettings;
use Zavyn\AdminTheme\Support\AccentCssVars;
use Zavyn\Core\Support\Hooks;

final class AdminThemeModule implements ZavynModule
{
    public static function register(): void
    {
        $kernel = Kernel::instance();
        $hooks  = new Hooks($kernel);

        // Expose feature defaults to Core
        $hooks->filter(Package::ID,'zavyn/features/defaults', [self::class, 'registerFeatureDefaults'], 10, 1);

        if (!Features::enabled('admin_theme_enabled', true)) {
            return;
        }

        // WP hooks
        Setup::register($hooks);

        // Settings + CSS vars
        AdminThemeSettings::register($hooks);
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
