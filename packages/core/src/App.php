<?php
declare(strict_types=1);

namespace Zavyn\Core;

use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Settings;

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
        // Admin hub
        add_action('zavyn/core/init', [Settings::class, 'register'], 1);
        add_action('zavyn/core/init', [Menu::class, 'register'], 1);

        /**
         * Modules can hook here:
         * add_action('zavyn/core/init', fn() => ... );
         */
        do_action('zavyn/core/init');
    }
}
