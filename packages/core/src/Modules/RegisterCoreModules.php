<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Services\Modules;

final class RegisterCoreModules
{
    public static function register(): void
    {
        Modules::add(CoreDefaultsModule::class);
        Modules::add(CoreSecuritySettingsModule::class);
        Modules::add(CoreAdminModule::class);

        Modules::add(CoreWpHardeningModule::class);
        Modules::add(CoreGutenbergModule::class);

        // Keep security last so settings + hardening exist first
        Modules::add(CoreSecurityModule::class);
    }
}
