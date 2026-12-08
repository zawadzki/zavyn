<?php
/**
 * Plugin Name:       Zavyn Content Builder
 * Description:       ACF-powered content builder module for Zavyn.
 * Version:           0.1.0
 * Author:            Zawdam
 * Text Domain:       zavyn-content-builder
 * Requires PHP:      8.1
 * Update URI:        https://zawdam.dev/zavyn-content-builder
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_init', static function (): void {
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
        return;
    }

    \Zavyn\Core\Support\PackageBootstrap::defineConstants(
        'ZAVYN_CONTENT_BUILDER',
        '0.1.0',
        __FILE__,
        'zavyn-content-builder',
        false
    );
}, 20);
