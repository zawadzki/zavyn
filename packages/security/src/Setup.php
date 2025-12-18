<?php
declare(strict_types=1);

namespace Zavyn\Security;

use Zavyn\Core\Support\I18n;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Support\Asset;

final class Setup
{
    public static function register(): void
    {
        // i18n
        add_action('admin_init', [self::class, 'loadTextdomain'], 0);
        add_action('change_locale', [self::class, 'loadTextdomain'], 0);

        add_action('admin_enqueue_scripts', [self::class, 'enqueueSettingsAssets'], 20);
    }

    public static function loadTextdomain(): void
    {
        I18n::loadMuPluginTextdomain(Package::TD, (string) ZAVYN_SECURITY_DIR);
    }

    private static function asset(string $relative): string
    {
        return Asset::url(
            ZAVYN_SECURITY_URL,
            ZAVYN_SECURITY_DIR,
            $relative,
            (string) ZAVYN_SECURITY_VERSION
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
            'zavyn-security-settings',
            self::asset('assets/dist/js/security-settings.js'),
            [],
            defined('ZAVYN_SECURITY_VERSION') ? ZAVYN_SECURITY_VERSION : null,
            true
        );
    }
}
