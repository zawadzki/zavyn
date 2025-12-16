<?php
declare(strict_types=1);

/**
 * Plugin Name:       Zavyn Admin Theme
 * Description:       Styling layer for WordPress + ACF + Classic Editor.
 * Version:           0.1.0
 * Author:            Zawdam
 * Text Domain:       zavyn-admin-theme
 * Requires PHP:      8.1
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('ZAVYN_CORE_VERSION')) {
    add_action('muplugins_loaded', static function () {
        if (!defined('ZAVYN_CORE_VERSION')) {
            add_action('admin_notices', static function () {
                echo '<div class="notice notice-error"><p><strong>Zavyn Admin Theme:</strong> Zavyn Core is required.</p></div>';
            });
            return;
        }

        if (!defined('ZAVYN_ADMIN_THEME_VERSION')) {
            define('ZAVYN_ADMIN_THEME_VERSION', '0.1.1');
            define('ZAVYN_ADMIN_THEME_FILE', __FILE__);
            define('ZAVYN_ADMIN_THEME_DIR', plugin_dir_path(__FILE__));
            define('ZAVYN_ADMIN_THEME_URL', content_url('mu-plugins/zavyn-admin-theme/'));
        }

        add_action('zavyn/core/init', static function () {
            \Zavyn\AdminTheme\Plugin::boot();
        });
    }, 20);

    return;
}

