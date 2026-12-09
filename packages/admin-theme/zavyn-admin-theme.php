<?php
declare(strict_types=1);

/**
 * Plugin Name:       Zavyn Admin Theme
 * Description:       Styling layer for WordPress + ACF + Classic Editor.
 * Version:           1.0.0-rc.2
 * Author:            Zawdam
 * Text Domain:       zavyn-admin-theme
 * Requires PHP:      8.1
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://zawdam.dev/zavyn-admin-theme
 *
 * Copyright (C) 2026 Zawdam
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public
 * License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later
 * version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
 * warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 * The full licence text is in the LICENSE file next to this file.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Release zip (scripts/release.sh) ships this plugin's own autoloader; a Composer install uses the project vendor/ instead.
if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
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
            '1.0.0-rc.2',
            __FILE__,
            'zavyn-admin-theme',
            str_starts_with(wp_normalize_path(__FILE__), wp_normalize_path(WPMU_PLUGIN_DIR) . '/')
        );
    };

    // Once every mu-plugin, network-activated and regular plugin is in (core may load after this file), before
    // core boots the kernel at plugins_loaded priority 1, the only reader of these constants.
    add_action('plugins_loaded', $boot, 0);
})();
