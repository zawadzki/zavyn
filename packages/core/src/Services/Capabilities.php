<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

use Zavyn\Core\Services\Features;

final class Capabilities
{
    /* =======================
     * Public API
     * ======================= */

    public static function currentUserAllowed(string $feature): bool
    {
        if (!is_user_logged_in()) {
            return false;
        }

        return match ($feature) {
            'svg_uploads' => self::svgUploadsAllowedForUserId((int) get_current_user_id()),
            default       => false,
        };
    }

    public static function canManageZavyn(?int $userId = null): bool
    {
        $userId ??= (int) get_current_user_id();
        if ($userId <= 0) return false;

        // WordPress-native capability
        if (user_can($userId, 'manage_options')) {
            return true;
        }

        // Future extension point:
        // - custom role
        // - Zavyn-specific capability
        // - per-user allowlist
        return false;
    }

    /* =======================
     * Feature internals
     * ======================= */

    private static function svgUploadsAllowedForUserId(int $userId): bool
    {
        if (!Features::enabled('svg_uploads')) return false;

        $ids = Features::value('svg_allowed_users', []);

        if (!is_array($ids) || !$ids) {
            return false;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        return in_array($userId, $ids, true);
    }
}
