<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Debug\DebugModule;
use Zavyn\Core\Kernel\ModuleRegistry;

final class RegisterCoreModules
{
    public static function register(): void
    {
        ModuleRegistry::add(CoreAdminModule::class, 5, 'core-admin');
        ModuleRegistry::add(DebugModule::class, 90, 'debug');
    }
}
