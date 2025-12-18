<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

final class Screen
{

    public static function isZavynSettingsPage(): bool
    {
        return self::match(
            ids:  ['toplevel_page_zavyn'],
            pages:['zavyn']
        );
    }

    public static function isZavynDebugPage(): bool
    {
        return self::match(
            ids:  ['tools_page_zavyn-debug'],
            pages:['zavyn-debug']
        );
    }

    public static function isAnyZavynPage(): bool
    {
        return self::isZavynSettingsPage() || self::isZavynDebugPage();
    }

    private static function match(array $ids = [], array $pages = []): bool
    {
        if (!is_admin()) {
            return false;
        }

        // Prefer current screen when available
        if (function_exists('get_current_screen')) {
            $screen = get_current_screen();
            if ($screen) {
                $id   = (string) ($screen->id ?? '');
                $base = (string) ($screen->base ?? '');

                foreach ($ids as $needle) {
                    if ($id === $needle || $base === $needle) {
                        return true;
                    }
                }
            }
        }

        // Fallback: ?page= param
        if (!empty($pages)) {
            $page = isset($_GET['page']) ? (string) $_GET['page'] : '';
            if (in_array($page, $pages, true)) {
                return true;
            }
        }

        return false;
    }
}
