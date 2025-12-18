<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

final class Features
{
    public const OPTION = 'zavyn_features';

    // In-request cache
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $raw = get_option(self::OPTION, []);
        self::$cache = is_array($raw) ? $raw : [];

        return self::$cache;
    }

    public static function enabled(string $key, bool $default = false): bool
    {
        $all = self::all();
        if (!array_key_exists($key, $all)) {
            return $default;
        }
        return (bool) $all[$key];
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function update(array $values): bool
    {
        // Merge, do not drop unknown keys
        $next = array_merge(self::all(), $values);
        self::$cache = $next;
        return update_option(self::OPTION, $next, false);
    }

    public static function resetCache(): void
    {
        self::$cache = null;
    }
}
