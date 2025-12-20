<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Admin\Settings\SettingsRegistry;
use Zavyn\Core\Package;

final class SettingsStore
{
    public static function register(): void
    {
        add_action('admin_init', [self::class, 'boot'], 1);
    }

    public static function boot(): void
    {
        self::registerGroup();
        SettingsRegistry::boot();
    }

    public static function registerGroup(): void
    {
        register_setting(Package::PARENT_SLUG, Package::PARENT_SLUG, [
            'type' => 'array',
            'default' => [],
            'sanitize_callback' => static fn($v) => is_array($v) ? $v : [],
        ]);
    }
}
