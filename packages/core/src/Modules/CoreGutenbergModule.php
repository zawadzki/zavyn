<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Wp\Gutenberg;

final class CoreGutenbergModule implements ZavynModule
{
    public static function register(): void
    {
        Gutenberg::register();
    }

    public static function boot(): void {}
}
