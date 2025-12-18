<?php
declare(strict_types=1);

namespace Zavyn\Core;

use Zavyn\Core\Services\Modules;

final class Kernel
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) return;
        self::$booted = true;

        // If plugins_loaded already happened (or is happening), run immediately.
        if (did_action('plugins_loaded') > 0) {
            self::run();
            return;
        }

        add_action('plugins_loaded', [self::class, 'run'], 1);
    }

    private static bool $ran = false;

    public static function run(): void
    {
        if (self::$ran) return;
        self::$ran = true;

        do_action('zavyn/kernel/init');

        do_action('zavyn/kernel/register_modules');

        add_action('update_option_zavyn_features', [\Zavyn\Core\Services\Features::class, 'resetCache'], 10, 0);

        Modules::boot();
    }
}
