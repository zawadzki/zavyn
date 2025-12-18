<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Install\Defaults;

final class CoreDefaultsModule implements ZavynModule
{
    public static function register(): void
    {
        Defaults::register();
    }

    public static function boot(): void {}
}
