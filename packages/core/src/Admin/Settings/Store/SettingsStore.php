<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Store;

use Zavyn\Core\Admin\Settings\Kernel\SettingsRegistrar;
use Zavyn\Core\Admin\Settings\Render\SettingsPage;
use Zavyn\Core\Package;

final class SettingsStore
{
    private static bool $booted = false;

    public static function register(): void
    {
        if (!is_admin()) {
            return;
        }

        // WP Settings API option registration should happen in admin_init
        add_action('admin_init', [self::class, 'boot'], 1);

        // Page scripts (and provider assets) are enqueued on admin pages
        SettingsPage::register();
    }

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        self::registerGroup();

        // Register provider options once
        SettingsRegistrar::registerOptions();
    }

    private static function registerGroup(): void
    {
        register_setting(Package::PARENT_SLUG, Package::PARENT_SLUG, [
            'type'              => 'array',
            'default'           => [],
            'sanitize_callback' => static fn($v) => is_array($v) ? $v : [],
        ]);
    }
}
