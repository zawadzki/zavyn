<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Admin;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;

final class Views
{
    /**
     * Locate a view file with override support
     *
     * Lookup order:
     * 1) Child theme:  /{theme_base}/{relative}
     * 2) Parent theme: /{theme_base}/{relative}
     * 3) Plugin:       /views/{relative}
     */
    public static function locate(string $relative): string
    {
        $relative = ltrim($relative, '/');

        $themeBase = (string) apply_filters('zavyn/content-builder/views/theme_base', 'zavyn/content-builder');
        $themeRel  = trailingslashit(trim($themeBase, '/')) . $relative;

        $child = trailingslashit((string) get_stylesheet_directory()) . $themeRel;
        if (is_readable($child)) return $child;

        $parent = trailingslashit((string) get_template_directory()) . $themeRel;
        if (is_readable($parent)) return $parent;

        $pluginDir = ContentBuilderPackage::dir();
        if ($pluginDir !== '') {
            $plugin = trailingslashit($pluginDir) . 'views/' . $relative;
            if (is_readable($plugin)) return $plugin;
        }

        return '';
    }

    /** @param array<string,mixed> $args */
    public static function render(string $relative, array $args = []): void
    {
        $file = self::locate($relative);
        if ($file === '') return;

        if ($args !== []) {
            extract($args, EXTR_SKIP);
        }

        include $file;
    }

    public static function renderFile(string $file, array $args = []): void
    {
        if ($file === '' || !is_readable($file)) return;

        if ($args !== []) {
            extract($args, EXTR_SKIP);
        }
        include $file;
    }
}
