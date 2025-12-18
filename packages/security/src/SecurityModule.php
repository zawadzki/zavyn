<?php
declare(strict_types=1);

namespace Zavyn\Security;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Security\Settings\SecuritySettings;
use Zavyn\Security\Admin\Ajax\UserSearch;
use Zavyn\Security\Wp\Security;
use Zavyn\Security\Install\Defaults;

final class SecurityModule implements ZavynModule
{
    public static function register(): void
    {
        Setup::register();
        Defaults::register();
        SecuritySettings::register();
        Security::register();
        UserSearch::register();
    }

    public static function boot(): void
    {
        // reserved
    }
}
