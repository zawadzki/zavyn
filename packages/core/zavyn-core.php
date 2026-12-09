<?php
/**
 * Plugin Name:       Zavyn Core
 * Plugin URI:        https://zawdam.dev
 * Description:       Core framework for Zavyn suite.
 * Version:           1.0.0-rc.2
 * Author:            Zawdam
 * Author URI:        https://zawdam.dev
 * Text Domain:       zavyn-core
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://zawdam.dev/zavyn-core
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

use Zavyn\Core\Kernel;
use Zavyn\Core\Modules\RegisterCoreModules;
use Zavyn\Core\Support\I18n;
use Zavyn\Core\Support\PackageBootstrap;

if (!defined('ABSPATH')) {
    exit;
}

// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
const ZAVYN_CORE_VERSION = '1.0.0-rc.2';

if (!defined('ZAVYN_CORE_DIR')) {
    define('ZAVYN_CORE_DIR', __DIR__);
}

// Handles symlinks + non-standard slugs
if (!defined('ZAVYN_CORE_URL')) {
    $url = '';
    if (class_exists(PackageBootstrap::class)) {
        $url = (new \ReflectionClass(PackageBootstrap::class))->getFileName() ? '' : '';
    }
    $fileReal   = wp_normalize_path((string) realpath(__FILE__));
    if ($fileReal === '' || !is_file($fileReal)) {
        $fileReal = wp_normalize_path(__FILE__);
    }
    $contentDir = wp_normalize_path((string) WP_CONTENT_DIR);
    if ($contentDir !== '' && str_starts_with($fileReal, $contentDir . '/')) {
        $rel    = ltrim(substr($fileReal, strlen($contentDir)), '/');
        $relDir = trailingslashit(dirname($rel));
        $url    = content_url($relDir);
    }
    if ($url === '') {
        // Fallback for a symlinked or moved folder: plugins_url() resolves symlinks of regular plugins.
        $url = str_starts_with(wp_normalize_path(__FILE__), wp_normalize_path(WPMU_PLUGIN_DIR) . '/')
            ? content_url('mu-plugins/zavyn-core/')
            : plugin_dir_url(__FILE__);
    }
    define('ZAVYN_CORE_URL', $url);
}

// -----------------------------------------------------------------------------
// Composer autoload
// -----------------------------------------------------------------------------
if (!defined('ZAVYN_VENDOR_AUTOLOAD')) {
    $abs = rtrim(wp_normalize_path(ABSPATH), '/');
    $bedrockRoot = str_ends_with($abs, '/web/wp') ? dirname($abs, 2) : '';

    // The release zip ships core's own vendor/ (Zavyn\Core only), so it wins over any project or wp-content autoloader.
    $candidates = [__DIR__ . '/vendor/autoload.php'];

    if ($bedrockRoot !== '') {
        $candidates[] = $bedrockRoot . '/vendor/autoload.php';
    }

    $candidates[] = WP_CONTENT_DIR . '/vendor/autoload.php';

    $candidates = apply_filters('zavyn/core/autoload_candidates', $candidates);

    foreach ($candidates as $f) {
        $f = (string) $f;
        if ($f !== '' && is_readable($f)) {
            define('ZAVYN_VENDOR_AUTOLOAD', $f);
            break;
        }
    }
}

if (!defined('ZAVYN_VENDOR_AUTOLOAD') || !is_readable((string) ZAVYN_VENDOR_AUTOLOAD)) {
    $shown = defined('ZAVYN_VENDOR_AUTOLOAD') ? (string) ZAVYN_VENDOR_AUTOLOAD : '(not resolved)';
    add_action('admin_notices', static function () use ($shown) {
        echo '<div class="notice notice-error"><p>';
        echo '<strong>Zavyn Core:</strong> ';
        echo esc_html__('Composer autoload not found.', 'zavyn-core') . ' ';
        echo '<code>' . esc_html($shown) . '</code>';
        echo '</p></div>';
    });
    return;
}

require_once (string) ZAVYN_VENDOR_AUTOLOAD;

// -----------------------------------------------------------------------------
// Minimal compatibility checks
// -----------------------------------------------------------------------------
add_action('plugins_loaded', static function (): void {
    if (version_compare(PHP_VERSION, '8.1.0', '<')) {
        add_action('admin_notices', static function () {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__('Zavyn Core requires PHP 8.1 or newer.', 'zavyn-core');
            echo '</p></div>';
        });
        return;
    }

    I18n::loadMuPluginTextdomain('zavyn-core', (string) ZAVYN_CORE_DIR);

    add_filter('zavyn/kernel/manifests', static function (array $providers): array {
        $providers[] = WP_CONTENT_DIR . '/mu-plugins';

        $providers[] = static function (): array {
            $files = [];

            $active = (array) get_option('active_plugins', []);
            if (is_multisite()) {
                $sitewide = (array) get_site_option('active_sitewide_plugins', []);
                $active = array_merge($active, array_keys($sitewide));
            }

            $active = array_unique(array_filter(array_map('strval', $active)));

            foreach ($active as $basename) {
                $slug = dirname($basename);
                if ($slug === '.' || $slug === '') {
                    continue;
                }

                $file = WP_CONTENT_DIR . '/plugins/' . $slug . '/zavyn.manifest.php';
                if (is_readable($file)) {
                    $files[] = wp_normalize_path($file);
                }
            }

            sort($files, SORT_STRING);
            return array_values(array_unique($files));
        };

        // dedupe string providers
        $out = [];
        $seen = [];
        foreach ($providers as $p) {
            if (is_string($p)) {
                $key = wp_normalize_path($p);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $out[] = $p;
                continue;
            }
            $out[] = $p;
        }

        return $out;
    }, 10, 1);

    if (class_exists(Kernel::class)) {
        add_action('zavyn/kernel/register_modules', [RegisterCoreModules::class, 'register'], 1);

        Kernel::instance()->boot();

        if (!did_action('zavyn/core/init')) {
            do_action('zavyn/core/init');
        }
        return;
    }

    add_action('admin_notices', static function () {
        echo '<div class="notice notice-error"><p>';
        echo esc_html__('Zavyn Core failed to boot (missing autoload or Zavyn\\Core\\Kernel). Run composer install.', 'zavyn-core');
        echo '</p></div>';
    });
}, 1);
