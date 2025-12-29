<?php
declare(strict_types=1);

namespace Zavyn\Core\Kernel;

use Zavyn\Core\Module\ModuleInterface;

final class ModuleRegistry
{
    private static bool $booted = false;

    /** @param class-string<ModuleInterface> $module */
    public static function add(string $module, int $priority = 50, ?string $id = null): void
    {
        if (self::$booted) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                throw new \RuntimeException("Cannot register module after kernel boot");
            }
            return;
        }

        if (!is_subclass_of($module, ModuleInterface::class)) {
            throw new \InvalidArgumentException("Module must implement ModuleInterface: {$module}");
        }

        $id = $id ?: self::inferId($module);
        \Zavyn\Core\Kernel::instance()->addModule($id, $module, $priority);
    }

    public static function markBooted(): void
    {
        self::$booted = true;
    }

    private static function inferId(string $class): string
    {
        // Simple stable fallback: last namespace segment lowercased, like "SecurityModule" => "security"
        $short = (string) preg_replace('/^.*\\\\/', '', $class);
        $short = preg_replace('/Module$/', '', $short) ?: $short;
        $short = strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $short));
        return $short ?: 'module';
    }
}
