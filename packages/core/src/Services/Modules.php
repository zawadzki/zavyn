<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

use Zavyn\Core\Contracts\ZavynModule;

final class Modules
{
    /** @var array<class-string<ZavynModule>> */
    private static array $modules = [];

    /** @var array<class-string<ZavynModule>> */
    private static array $bootOrder = [];

    private static bool $booted = false;

    /** @param class-string<ZavynModule> $module */
    public static function add(string $module): void
    {
        if (self::$booted) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                throw new \RuntimeException("Cannot register module after kernel boot");
            }
            return;
        }
        if (!is_subclass_of($module, ZavynModule::class)) {
            throw new \InvalidArgumentException("Module must implement ZavynModule: {$module}");
        }
        if (!in_array($module, self::$modules, true)) {
            self::$modules[] = $module;
        }
    }

    /** @return array<class-string<ZavynModule>> */
    public static function all(): array
    {
        return self::$modules;
    }

    public static function boot(): void
    {
        if (self::$booted) return;
        self::$booted = true;

        foreach (self::$modules as $m) {
            $m::register();
            self::$bootOrder[] = $m;
        }

        foreach (self::$modules as $m) {
            $m::boot();
        }

        do_action('zavyn/kernel/booted', self::$modules);
    }

    /** @return array<class-string<ZavynModule>> */
    public static function bootOrder(): array
    {
        return self::$bootOrder;
    }

    public static function isBooted(): bool
    {
        return self::$booted;
    }
}
