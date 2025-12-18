<?php
/**
 * Plugin Name: Zavyn Security
 * Description: Security module for Zavyn.
 * Version:           0.1.0
 * Author:            Zawdam
 * Text Domain:       zavyn-security
 * Requires PHP:      8.1
 */

declare(strict_types=1);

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
                    'Zavyn Security:',
                    'zavyn-security'
                ),
                esc_html__(
                    'Zavyn Core is required.',
                    'zavyn-security'
                )
            );
        });
        return;
    }

    // Define constants once Core is available
    if (!defined('ZAVYN_SECURITY_VERSION')) {
        define('ZAVYN_SECURITY_VERSION', '0.1.1');
        define('ZAVYN_SECURITY_FILE', __FILE__);
        define('ZAVYN_SECURITY_DIR', plugin_dir_path(__FILE__));
        define('ZAVYN_SECURITY_URL', content_url('mu-plugins/zavyn-security/'));
    }

    // Boot only when Core signals it’s ready
    add_action('zavyn/kernel/register_modules', static function (): void {
        \Zavyn\Core\Services\Modules::add(\Zavyn\Security\SecurityModule::class);
    }, 10);
}, 20);
