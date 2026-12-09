<?php
/**
 * Plugin Name:       Zavyn Content Builder
 * Description:       ACF-powered content builder module for Zavyn.
 * Version:           1.0.0-rc.3
 * Author:            Zawdam
 * Text Domain:       zavyn-content-builder
 * Requires PHP:      8.1
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://zawdam.dev/zavyn-content-builder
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

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// Release zip (scripts/release.sh) ships this plugin's own autoloader; a Composer install uses the project vendor/ instead.
if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// plugins_loaded, not admin_init: the front end needs the URL constant too (the block styles and script, T-74).
add_action('plugins_loaded', static function (): void {
    if (!class_exists(\Zavyn\Core\Support\PackageBootstrap::class)) {
        if (is_admin() && current_user_can('activate_plugins')) {
            add_action('admin_notices', static function (): void {
                printf(
                    '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
                    esc_html__('Zavyn Content Builder', 'zavyn-content-builder'),
                    esc_html__('Zavyn Core is required.', 'zavyn-content-builder')
                );
            });
        }
        return;
    }

    \Zavyn\Core\Support\PackageBootstrap::defineConstants(
        'ZAVYN_CONTENT_BUILDER',
        '1.0.0-rc.3',
        __FILE__,
        'zavyn-content-builder',
        false
    );
}, 0);
