<?php
declare(strict_types=1);

/**
 * Plugin Name:       Zavyn Admin Theme
 * Description:       Styling layer for WordPress + ACF + Classic Editor.
 * Version:           0.1.2
 * Author:            Zawdam
 * Text Domain:       zavyn-admin-theme
 * Requires PHP:      8.1
 * Update URI:        https://zawdam.dev/zavyn-admin-theme
 */

if (!defined('ABSPATH')) {
    exit;
}

(static function (): void {
    $boot = static function (): void {
        if (!class_exists(\Zavyn\Core\Support\PackageBootstrap::class)) {
            // Core might not be loaded yet
            add_action('plugins_loaded', static function (): void {
                if (!class_exists(\Zavyn\Core\Support\PackageBootstrap::class)) {
                    if (is_admin() && current_user_can('activate_plugins')) {
                        add_action('admin_notices', static function (): void {
                            printf(
                                '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
                                esc_html__('Zavyn Admin Theme', 'zavyn-admin-theme'),
                                esc_html__('Zavyn Core is required.', 'zavyn-admin-theme')
                            );
                        });
                    }
                }
            }, 1);

            return;
        }

        \Zavyn\Core\Support\PackageBootstrap::defineConstants(
            'ZAVYN_ADMIN_THEME',
            '0.1.2',
            __FILE__,
            'zavyn-admin-theme',
            str_starts_with(wp_normalize_path(__FILE__), wp_normalize_path(WPMU_PLUGIN_DIR) . '/')
        );
    };

    // As an mu-plugin: once all mu-plugins are in. As a regular plugin: once all plugins are in (core may load
    // after this file), before core boots the kernel at plugins_loaded priority 1.
    did_action('muplugins_loaded') ? add_action('plugins_loaded', $boot, 0) : add_action('muplugins_loaded', $boot, 20);
})();
