<?php
declare(strict_types=1);

namespace Zavyn\Security\Support;

use Zavyn\Core\Admin\Settings\SettingsRegistry;

final class SecurityOptions
{
    private const KEY = 'security';

    /** @var array<string,mixed>|null */
    private static ?array $cache = null;

    /** @return array<string,mixed> */
    public static function all(): array
    {
        // Cache per request (optional but reduces repeated get_option calls)
        if (self::$cache !== null) {
            return self::$cache;
        }
        return self::$cache = SettingsRegistry::all(self::KEY);
    }

    public static function value(string $field, mixed $fallback = null): mixed
    {
        $all = self::all();
        return array_key_exists($field, $all) ? $all[$field] : $fallback;
    }

    public static function enabled(string $field, bool $fallback = false): bool
    {
        return (bool) self::value($field, $fallback);
    }

    public static function currentUserCanSvg(): bool
    {
        if (!is_user_logged_in()) {
            return false;
        }

        if (!self::enabled('svg_uploads')) {
            return false;
        }

        $ids = self::value('svg_allowed_users', []);
        if (!is_array($ids) || !$ids) {
            return false;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        return in_array((int) get_current_user_id(), $ids, true);
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
