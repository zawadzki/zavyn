<?php

declare(strict_types=1);

namespace Zavyn\Core;

use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Support\Asset;

final class Setup
{
    public static function register(): void
    {
        add_action('admin_enqueue_scripts', [self::class, 'enqueueSettingsAssets'], 20);
    }

    private static function asset(string $relative): string
    {
        return Asset::url(
            ZAVYN_CORE_URL,
            ZAVYN_CORE_DIR,
            $relative,
            (string)ZAVYN_CORE_VERSION
        );
    }

    public static function enqueueSettingsAssets(string $hook): void
    {
        // Only load on Zavyn settings page
        if ($hook !== 'toplevel_page_zavyn') {
            return;
        }

        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        wp_enqueue_script(
            'zavyn-core-settings-hub',
            self::asset('assets/dist/js/settings-hub.js'),
            [],
            defined('ZAVYN_CORE_VERSION') ? ZAVYN_CORE_VERSION : null,
            true
        );
    }
}
