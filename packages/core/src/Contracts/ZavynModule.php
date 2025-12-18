<?php
declare(strict_types=1);

namespace Zavyn\Core\Contracts;

interface ZavynModule
{
    // Attach actions/filters
    public static function register(): void;

    // Runtime boot
    public static function boot(): void;
}
