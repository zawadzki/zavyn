<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

final class Capabilities
{
    /* =======================
     * Public API
     * ======================= */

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
}
