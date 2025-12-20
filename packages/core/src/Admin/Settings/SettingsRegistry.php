<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings;

final class SettingsRegistry
{
    /** @var array<string,SettingSpec> */
    private static array $specs = [];

    private static bool $booted = false;

    public static function register(SettingSpec $spec): void
    {
        if (self::$booted) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                throw new \RuntimeException(
                    "Cannot register settings after SettingsRegistry boot: {$spec->key}"
                );
            }
            return;
        }

        if (isset(self::$specs[$spec->key])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                throw new \InvalidArgumentException(
                    "Duplicate settings key registered: {$spec->key}"
                );
            }
            return;
        }

        self::$specs[$spec->key] = $spec;
    }

    // Boot once
    public static function boot(): void
    {
        if (self::$booted) return;
        self::$booted = true;

        if (!is_admin()) return;

        // If admin_init already ran, run now.
        if (did_action('admin_init')) {
            self::registerAll();
            return;
        }

        add_action('admin_init', [self::class, 'registerAll'], 1);
    }

    /**
     * Registers all specs via WP Settings API.
     * Public so core can call it directly if needed
     */
    public static function registerAll(): void
    {
        foreach (self::$specs as $spec) {
            register_setting(
                $spec->group,
                $spec->option,
                [
                    'type'              => $spec->type,
                    'sanitize_callback' => $spec->sanitize,
                    'default'           => $spec->defaults,
                    'show_in_rest'      => false,
                ]
            );

            // Ensure option exists so defaults always merge
            if (get_option($spec->option, null) === null) {
                add_option($spec->option, $spec->defaults, '', $spec->autoload);
            }
        }
    }

    public static function spec(string $key): SettingSpec
    {
        if (!isset(self::$specs[$key])) {
            throw new \InvalidArgumentException("Unknown settings key: {$key}");
        }
        return self::$specs[$key];
    }

    /** @return array<string,mixed> */
    public static function all(string $key): array
    {
        $spec = self::spec($key);

        $raw = get_option($spec->option, []);
        if (!is_array($raw)) $raw = [];

        return self::mergeDefaults($spec->defaults, $raw);
    }

    public static function value(string $key, string $field, mixed $fallback = null): mixed
    {
        $all = self::all($key);
        return array_key_exists($field, $all) ? $all[$field] : $fallback;
    }

    public static function enabled(string $key, string $field): bool
    {
        return (bool) self::value($key, $field, false);
    }

    public static function for(string $key): SettingsAccessor
    {
        return new SettingsAccessor($key);
    }

    /** @param array<string,mixed> $defaults */
    private static function mergeDefaults(array $defaults, array $raw): array
    {
        foreach ($defaults as $k => $v) {
            if (!array_key_exists($k, $raw)) {
                $raw[$k] = $v;
                continue;
            }
            if (is_array($v) && is_array($raw[$k])) {
                $raw[$k] = self::mergeDefaults($v, $raw[$k]);
            }
        }
        return $raw;
    }
}
