<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Admin\Settings\SecuritySettings;

final class CoreSecuritySettingsModule implements ZavynModule
{
    public static function register(): void
    {
        SecuritySettings::register();
    }

    public static function boot(): void {}
}
