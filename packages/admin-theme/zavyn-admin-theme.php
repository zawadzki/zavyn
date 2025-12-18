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

/**
 * Defer everything until MU plugins are loaded
 * Core defines ZAVYN_CORE_VERSION during its bootstrap
 */
add_action('muplugins_loaded', static function (): void {
    if (!defined('ZAVYN_CORE_VERSION')) {
        add_action('admin_notices', static function (): void {
            printf(
                '<div class="notice notice-error"><p><strong>%s</strong> %s</p></div>',
                esc_html__(
                    'Zavyn Admin Theme:',
                    'zavyn-admin-theme'
                ),
                esc_html__(
                    'Zavyn Core is required.',
                    'zavyn-admin-theme'
                )
            );
        });
        return;
    }

    // Define constants once Core is available
    if (!defined('ZAVYN_ADMIN_THEME_VERSION')) {
        define('ZAVYN_ADMIN_THEME_VERSION', '0.1.1');
        define('ZAVYN_ADMIN_THEME_FILE', __FILE__);
        define('ZAVYN_ADMIN_THEME_DIR', plugin_dir_path(__FILE__));
        define('ZAVYN_ADMIN_THEME_URL', content_url('mu-plugins/zavyn-admin-theme/'));
    }

    // Boot only when Core signals it’s ready
    add_action('zavyn/kernel/register_modules', static function (): void {
        \Zavyn\Core\Services\Modules::add(\Zavyn\AdminTheme\AdminThemeModule::class);
    }, 10);
}, 20);

