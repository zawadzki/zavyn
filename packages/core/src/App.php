<?php
declare(strict_types=1);

namespace Zavyn\Core;

use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Settings;
use Zavyn\Core\Admin\Ajax\UserSearch;
use Zavyn\Core\Wp\Gutenberg;
use Zavyn\Core\Admin\Settings\SecuritySettings;
use Zavyn\Core\Wp\Security\SvgUploads;
use Zavyn\Core\Wp\Security\AuthPolicy;
use Zavyn\Core\Wp\Security\Hardening;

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
        if(is_admin()) {
            add_action('zavyn/core/init', [SecuritySettings::class, 'register'], 1);
            add_action('zavyn/core/init', [UserSearch::class, 'register'], 1);
            add_action('zavyn/core/init', [Setup::class, 'register'], 1);
            add_action('zavyn/core/init', [Settings::class, 'register'], 1);
            add_action('zavyn/core/init', [Menu::class, 'register'], 1);
        }

        add_action('zavyn/core/init', [SvgUploads::class, 'register'], 1);
        add_action('zavyn/core/init', [AuthPolicy::class, 'register'], 1);
        add_action('zavyn/core/init', [Hardening::class, 'register'], 1);
        add_action('zavyn/core/init', [Gutenberg::class, 'register'], 1);

        /**
         * Modules can hook here:
         * add_action('zavyn/core/init', fn() => ... );
         */
        do_action('zavyn/core/init');
    }
}
