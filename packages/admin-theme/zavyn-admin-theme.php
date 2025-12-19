<?php
declare(strict_types=1);

/**
 * Plugin Name:       Zavyn Admin Theme
 * Description:       Styling layer for WordPress + ACF + Classic Editor.
 * Version:           0.1.1
 * Author:            Zawdam
 * Text Domain:       zavyn-admin-theme
 * Requires PHP:      8.1
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('muplugins_loaded', static function (): void {
    if (!defined('ZAVYN_CORE_VERSION') || !class_exists(\Zavyn\Core\Support\PackageBootstrap::class)) {
        if (is_admin() && current_user_can('activate_plugins')) {
            add_action('admin_notices', static function (): void {
                printf(
                    '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
                    esc_html__('Zavyn Admin Theme', 'zavyn-admin-theme'),
                    esc_html__('Zavyn Core (MU) is required.', 'zavyn-admin-theme')
                );
            });
        }
        return;
    }

    \Zavyn\Core\Support\PackageBootstrap::defineConstants(
        'ZAVYN_ADMIN_THEME',
        '0.1.2',
        __FILE__,
        'zavyn-admin-theme',
        true
    );
}, 20);
