<?php
declare(strict_types=1);

namespace Zavyn\Security;

use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Support\Hooks;
use Zavyn\Core\Support\I18n;
use Zavyn\Security\Support\Assets;

final class Setup
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(Package::ID, 'admin_init', [self::class, 'loadTextdomain'], 0, 0);
        $hooks->action(Package::ID, 'change_locale', [self::class, 'loadTextdomain'], 0, 0);
        $hooks->action(Package::ID, 'login_init', [self::class, 'loadTextdomain'], 0, 0);

        // WP passes $hook here
        $hooks->action(Package::ID, 'admin_enqueue_scripts', [self::class, 'enqueueSettingsAssets'], 20, 1);
    }

    public static function loadTextdomain(): void
    {
        static $loadedLocale = null;

        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        if ($loadedLocale === $locale) {
            return;
        }
        $loadedLocale = $locale;

        $dir = Package::dir();
        if ($dir !== '') {
            I18n::loadMuPluginTextdomain(Package::TD, $dir);
        }
    }

    public static function enqueueSettingsAssets(string $hook): void
    {
        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        wp_enqueue_script(
            'zavyn-security-settings',
            Assets::url('assets/dist/js/security-settings.js'),
            [],
            Package::version(),
            true
        );
    }
}
