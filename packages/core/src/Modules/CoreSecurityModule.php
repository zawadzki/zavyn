<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Wp\Security\Security;

final class CoreSecurityModule implements ZavynModule
{
    public static function register(): void
    {
        // If this attaches hooks, it belongs in register().
        Security::boot();
    }

    public static function boot(): void {}
}
