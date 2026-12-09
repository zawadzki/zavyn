<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\AdminTheme\Package as AdminThemePackage;
use Zavyn\AdminTheme\Admin\Settings\AdminThemeProvider;
use Zavyn\AdminTheme\Support\AccentCssVars;
use Zavyn\Core\Admin\Settings\Kernel\ProvidersRegistry;
use Zavyn\Core\Module\ModuleInterface;
use Zavyn\Core\Kernel;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Support\Hooks;

final class AdminThemeModule implements ModuleInterface
{
    public static function register(): void
    {
        $kernel = Kernel::instance();
        $hooks  = new Hooks($kernel);

        // Expose feature defaults to Core
        $hooks->filter(AdminThemePackage::ID, 'zavyn/features/defaults', [self::class, 'registerFeatureDefaults'], 10, 1);

        add_action('zavyn/settings/register_providers', static function (ProvidersRegistry $r): void {
            $r->addProvider(AdminThemeProvider::class);
        }, 10);

        // Feature gate
        if (!Features::enabled('admin_theme_enabled', true)) {
            return;
        }

        // WP hooks
        Setup::register($hooks);

        // CSS vars printer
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
