<?php
/**
 * Plugin Name:       Zavyn Content Builder
 * Description:       ACF-powered content builder module for Zavyn.
 * Version:           0.1.5
 * Author:            Zawdam
 * Text Domain:       zavyn-content-builder
 * Requires PHP:      8.1
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

(static function (): void {
    $boot = static function (): void {
        if (!class_exists(\Zavyn\Core\Support\PackageBootstrap::class)) {
            add_action('plugins_loaded', static function (): void {
                if (!class_exists(\Zavyn\Core\Support\PackageBootstrap::class)) {
                    if (is_admin() && current_user_can('activate_plugins')) {
                        add_action('admin_notices', static function (): void {
                            printf(
                                '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
                                esc_html__('Zavyn Content Builder', 'zavyn-content-builder'),
                                esc_html__('Zavyn Core (MU) is required.', 'zavyn-content-builder')
                            );
                        });
                    }
                }
            }, 1);
            return;
        }

        \Zavyn\Core\Support\PackageBootstrap::defineConstants(
            'ZAVYN_CONTENT_BUILDER',
            '0.1.5',
            __FILE__,
            'zavyn-content-builder',
            false
        );
    };

    add_action('plugins_loaded', $boot, 1);
})();

add_action('wp_enqueue_scripts', static function (): void {
    if (wp_script_is('zavyn-content-builder-ui', 'enqueued')) {
        return;
    }

    $rel = 'assets/dist/js/content-builder-ui.js';
    $path = __DIR__ . '/' . $rel;
    if (!is_file($path)) {
        return;
    }

    $ver = (string) filemtime($path);
    $url = plugin_dir_url(__FILE__) . $rel;

    wp_enqueue_script('zavyn-content-builder-ui', $url, [], $ver, true);

    $cssRel = 'assets/dist/js/content-builder-ui.css';
    $cssPath = __DIR__ . '/' . $cssRel;
    if (is_file($cssPath)) {
        wp_enqueue_style('zavyn-content-builder-ui', plugin_dir_url(__FILE__) . $cssRel, [], (string) filemtime($cssPath));
    }
});
