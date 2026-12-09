<?php
declare(strict_types=1);

namespace Zavyn\Core\Module;

interface ModuleInterface
{
    // Register providers
    public static function register(): void;

    // Runtime boot
    public static function boot(): void;
}
