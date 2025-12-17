<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

final class SettingsStore
{
    public static function register(): void
    {
        add_action('admin_init', [self::class, 'registerGroup'], 1);
    }

    public static function registerGroup(): void
    {
        register_setting(Menu::PARENT_SLUG, Menu::PARENT_SLUG, [
            'type' => 'array',
            'default' => [],
            'sanitize_callback' => static fn($v) => is_array($v) ? $v : [],
        ]);
    }
}
