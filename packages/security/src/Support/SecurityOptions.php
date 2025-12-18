<?php
declare(strict_types=1);

namespace Zavyn\Security\Support;

use Zavyn\Security\Package;

final class SecurityOptions
{
    /** @return array<string,mixed> */
    public static function all(): array
    {
        $opt = get_option(Package::OPTION, []);
        return wp_parse_args(is_array($opt) ? $opt : [], Package::DEFAULTS);
    }

    public static function enabled(string $key): bool
    {
        $opt = self::all();
        return !empty($opt[$key]);
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        $opt = self::all();
        return $opt[$key] ?? $default;
    }

    public static function currentUserCanSvg(): bool
    {
        if (!is_user_logged_in() || !self::enabled('svg_uploads')) {
            return false;
        }

        $ids = self::value('svg_allowed_users', []);
        if (!is_array($ids) || !$ids) {
            return false;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        return in_array((int) get_current_user_id(), $ids, true);
    }
}
