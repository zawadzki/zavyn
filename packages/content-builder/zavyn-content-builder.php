<?php
/**
 * Plugin Name:       Zavyn Content Builder
 * Description:       ACF-powered content builder module for Zavyn.
 * Version:           0.1.0
 * Author:            Zawdam
 * Text Domain:       zavyn-content-builder
 * Requires PHP:      8.1
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// Constants: define immediately (safe, no dependency on Core)
defined('ZAVYN_CONTENT_BUILDER_VERSION') || define('ZAVYN_CONTENT_BUILDER_VERSION', '0.1.0');
defined('ZAVYN_CONTENT_BUILDER_FILE')    || define('ZAVYN_CONTENT_BUILDER_FILE', __FILE__);
defined('ZAVYN_CONTENT_BUILDER_DIR')     || define('ZAVYN_CONTENT_BUILDER_DIR', plugin_dir_path(__FILE__));
defined('ZAVYN_CONTENT_BUILDER_URL')     || define('ZAVYN_CONTENT_BUILDER_URL', content_url('plugins/zavyn-content-builder/'));

// Optional: admin notice if Core missing
add_action('plugins_loaded', static function (): void {
    if (defined('ZAVYN_CORE_VERSION')) {
        return;
    }

    if (!is_admin() || !current_user_can('activate_plugins')) {
        return;
    }

    add_action('admin_notices', static function (): void {
        printf(
            '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
            esc_html__('Zavyn Content Builder', 'zavyn-content-builder'),
            esc_html__('Zavyn Core (MU) is required.', 'zavyn-content-builder')
        );
    });
}, 1);
