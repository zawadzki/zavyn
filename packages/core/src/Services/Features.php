<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

final class Features
{
    public const OPTION = 'zavyn_features';

    private static ?array $cache = null;

    /** @return array<string,mixed> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $raw = get_option(self::OPTION, []);
        self::$cache = is_array($raw) ? $raw : [];

        return self::$cache;
    }

    /** @return array<string,mixed> */
    public static function defaults(): array
    {
        /**
         * Feature defaults from all modules.
         *
         * Each module should return an associative array:
         *   [ 'some_feature_key' => true/false, ... ]
         * A Pro feature uses [ 'key' => [ 'default' => bool, 'requires_pro' => true ] ] (see License::allows()).
         */
        $defaults = apply_filters('zavyn/features/defaults', []);
        return is_array($defaults) ? $defaults : [];
    }

    public static function enabled(string $key, ?bool $default = null): bool
    {
        $all = self::all();

        if (array_key_exists($key, $all)) {
            return (bool) $all[$key];
        }

        if ($default !== null) {
            return $default;
        }

        return (bool) self::defaultOf(self::defaults()[$key] ?? false);
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (array_key_exists($key, $all)) {
            return $all[$key];
        }

        $defaults = self::defaults();
        return array_key_exists($key, $defaults) ? self::defaultOf($defaults[$key]) : $default;
    }

    /** Unwraps the array form used by Pro features. */
    private static function defaultOf(mixed $def): mixed
    {
        return is_array($def) ? ($def['default'] ?? false) : $def;
    }

    public static function update(array $values): bool
    {
        $next = array_merge(self::all(), $values);
        self::$cache = $next;
        return update_option(self::OPTION, $next, false);
    }

    /** @return array<string,bool> */
    public static function resolved(): array
    {
        $defaults = self::defaults();
        $out = [];
        foreach (array_keys($defaults) as $k) {
            $out[$k] = self::enabled($k);
        }
        return $out;
    }

    public static function resetCache(): void
    {
        self::$cache = null;
    }

    public static function register(): void
    {
        add_action('update_option_' . self::OPTION, [self::class, 'resetCache'], 10, 0);
        add_action('add_option_' . self::OPTION, [self::class, 'resetCache'], 10, 0);
        add_action('delete_option_' . self::OPTION, [self::class, 'resetCache'], 10, 0);
    }
}
