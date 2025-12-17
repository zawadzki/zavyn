<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

final class Screen
{
    public static function isZavynSettingsPage(): bool
    {
        if (!is_admin()) {
            return false;
        }

        if (!function_exists('get_current_screen')) {
            return false;
        }

        $screen = get_current_screen();
        if (!$screen) {
            return false;
        }

        // Prefer screen id/base over $_GET when possible
        $id = (string) ($screen->id ?? '');
        if ($id !== '' && (str_contains($id, 'zavyn') || str_contains($id, 'toplevel_page_zavyn'))) {
            return true;
        }

        // Fallback when screen id is not reliable
        $page = isset($_GET['page']) ? (string) $_GET['page'] : '';
        return $page === 'zavyn';
    }
}
