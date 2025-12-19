<?php
/**
 * Plugin Name:       Zavyn Security
 * Description:       Security module for Zavyn.
 * Version:           0.1.0
 * Author:            Zawdam
 * Text Domain:       zavyn-security
 * Requires PHP:      8.1
 */

declare(strict_types=1);

if (!defined('ABSPATH')) exit;

add_action('muplugins_loaded', static function (): void {
    $hasCore = defined('ZAVYN_CORE_VERSION');
    $hasHelper = $hasCore && class_exists(\Zavyn\Core\Support\PackageBootstrap::class);

    if (!$hasHelper) {
        if (is_admin() && current_user_can('activate_plugins')) {
            add_action('admin_notices', static function (): void {
                printf(
                    '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
                    esc_html__('Zavyn Security', 'zavyn-security'),
                    esc_html__('Zavyn Core (MU) is required.', 'zavyn-security')
                );
            });
        }
        return;
    }

    \Zavyn\Core\Support\PackageBootstrap::defineConstants(
        'ZAVYN_SECURITY',
        '0.1.1',
        __FILE__,
        'zavyn-security',
        true
    );
}, 20);
