<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

final class Screen
{
    public static function isZavynSettingsPage(): bool
    {
        if (!is_admin() || !function_exists('get_current_screen')) {
            return false;
        }

        $screen = get_current_screen();
        if (!$screen) {
            return false;
        }

        $id   = (string) ($screen->id ?? '');
        $base = (string) ($screen->base ?? '');

        // id: 'toplevel_page_zavyn' (and base: 'toplevel_page_zavyn')
        if ($id === 'toplevel_page_zavyn' || $base === 'toplevel_page_zavyn') {
            return true;
        }

        // Fallback: page query arg
        $page = isset($_GET['page']) ? (string) $_GET['page'] : '';
        return $page === 'zavyn';
    }
}
