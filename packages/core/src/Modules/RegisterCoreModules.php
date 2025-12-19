<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Services\Modules;

final class RegisterCoreModules
{
    public static function register(): void
    {
        Modules::add(\Zavyn\Core\Modules\CoreAdminModule::class, 15, 'core-admin');
        Modules::add(\Zavyn\Core\Debug\DebugModule::class, 90, 'debug');
    }
}
