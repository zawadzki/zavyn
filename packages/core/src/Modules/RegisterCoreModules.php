<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Services\Modules;

final class RegisterCoreModules
{
    public static function register(): void
    {
        Modules::add(CoreAdminModule::class);
    }
}
