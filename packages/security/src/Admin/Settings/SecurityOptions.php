<?php
declare(strict_types=1);

namespace Zavyn\Security\Admin\Settings;

use Zavyn\Security\Package as SecurityPackage;

final class SecurityOptions
{
    /** @return array<string,mixed> */
    public static function all(): array
    {
        $raw = get_option(SecurityPackage::OPTION, []);
        $raw = is_array($raw) ? $raw : [];

        return self::mergeDefaults(SecurityPackage::DEFAULTS, $raw);
    }

    public static function value(string $key, mixed $fallback = null): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $fallback;
    }

    public static function enabled(string $key, bool $fallback = false): bool
    {
        $v = self::value($key, $fallback);

        // Your sanitizer stores bools; defaults are 0/1, so normalize both.
        if (is_bool($v)) {
            return $v;
        }
        if (is_int($v)) {
            return $v === 1;
        }
        if (is_string($v)) {
            return $v === '1' || strtolower($v) === 'true';
        }

        return (bool) $v;
    }

    public static function currentUserCanSvg(): bool
    {
        if (!is_user_logged_in()) {
            return false;
        }

        // master toggle
        if (!self::enabled('svg_uploads')) {
            return false;
        }

        $ids = self::value('svg_allowed_users', []);
        if (!is_array($ids) || $ids === []) {
            return false;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        return in_array((int) get_current_user_id(), $ids, true);
    }

    /** @param array<string,mixed> $defaults @param array<string,mixed> $raw */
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
