<?php
declare(strict_types=1);

namespace Zavyn\Core;

use Zavyn\Core\Install\Defaults;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\SettingsStore;
use Zavyn\Core\Admin\Ajax\UserSearch;
use Zavyn\Core\Admin\Settings\SecuritySettings;
use Zavyn\Core\Admin\Notices\IntegrityNotices;
use Zavyn\Core\Wp\Gutenberg;
use Zavyn\Core\Wp\Security\Security;
use Zavyn\Core\Wp\Security\SvgUploads;
use Zavyn\Core\Wp\Security\AuthPolicy;
use Zavyn\Core\Wp\Security\Hardening;
use Zavyn\Core\Wp\Security\UploadMimes;

final class App
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        // Central hook point
        add_action('init', [self::class, 'init'], 1);
    }

    public static function init(): void
    {
        Defaults::register();

        // Security settings
        add_action('zavyn/core/init', [SecuritySettings::class, 'register'], 1);

        // Admin-only systems
        if (is_admin()) {
            add_action('zavyn/core/init', [UserSearch::class, 'register'], 1);
            add_action('zavyn/core/init', [Setup::class, 'register'], 1);
            add_action('zavyn/core/init', [SettingsStore::class, 'register'], 1);
            add_action('zavyn/core/init', [Menu::class, 'register'], 1);
            add_action('zavyn/core/init', [IntegrityNotices::class, 'register'], 1);
        }

        // Security modules — gated by settings
        add_action('zavyn/core/init', [Security::class, 'boot'], 1);

        // Always-on core hardening
        add_action('zavyn/core/init', [UploadMimes::class, 'register'], 1);
        add_action('zavyn/core/init', [SvgUploads::class, 'register'], 1);
        add_action('zavyn/core/init', [AuthPolicy::class, 'register'], 1);
        add_action('zavyn/core/init', [Hardening::class, 'register'], 1);
        add_action('zavyn/core/init', [Gutenberg::class, 'register'], 1);

        // Final dispatch point
        do_action('zavyn/core/init');
    }
}
