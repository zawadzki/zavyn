<?php
declare(strict_types=1);

namespace Zavyn\Blocks\Admin;

final class Views
{
    /**
     * Locate a view file with override support
     *
     * Lookup order:
     * 1) Child theme: /zavyn/blocks/{relative}
     * 2) Parent theme: /zavyn/blocks/{relative}
     * 3) Plugin: /views/{relative}
     */
    public static function locate(string $relative): string
    {
        $relative = ltrim($relative, '/');

        $themeBase = apply_filters('zavyn/blocks/views/theme_base', 'zavyn/blocks/');
        $themeRel  = trailingslashit($themeBase) . $relative;

        // Child theme override
        $child = trailingslashit((string) get_stylesheet_directory()) . $themeRel;
        if (is_readable($child)) {
            return $child;
        }

        // Parent theme override
        $parent = trailingslashit((string) get_template_directory()) . $themeRel;
        if (is_readable($parent)) {
            return $parent;
        }

        // Plugin fallback
        $plugin = trailingslashit((string) ZAVYN_BLOCKS_DIR) . 'views/' . $relative;
        if (is_readable($plugin)) {
            return $plugin;
        }

        return '';
    }

    /**
     * Render a view file
     * @param string $relative
     * @param array  $args)
     */
    public static function render(string $relative, array $args = []): void
    {
        $file = self::locate($relative);

        if ($file === '') {
            return;
        }

        if ($args !== []) {
            extract($args, EXTR_SKIP);
        }

        include $file;
    }
}
