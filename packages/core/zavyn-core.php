<?php

/**
 * Plugin Name:       Zavyn Core
 * Plugin URI:        https://zawdam.dev
 * Description:       Core framework for Zavyn suite.
 * Version:           0.1.0
 * Author:            Zawdam
 * Author URI:        https://zawdam.dev
 * Text Domain:       zavyn-core
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      8.1
 */

declare(strict_types=1);

use Zavyn\Core\Kernel;
use Zavyn\Core\Modules\RegisterCoreModules;
use Zavyn\Core\Support\I18n;

if (! defined('ABSPATH')) {
    exit;
}

// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
const ZAVYN_CORE_VERSION = '0.1.0';

if (!defined('ZAVYN_CORE_DIR')) {
    define('ZAVYN_CORE_DIR', __DIR__);
}

if (!defined('ZAVYN_CORE_URL')) {
    define('ZAVYN_CORE_URL', content_url('mu-plugins/zavyn-core/'));
}

// -----------------------------------------------------------------------------
// Composer autoload
// -----------------------------------------------------------------------------

// Detect Bedrock root before autoload exists
$abs = rtrim(ABSPATH, '/');
$bedrockRoot = str_ends_with($abs, '/web/wp') ? dirname($abs, 2) : $abs;

define('ZAVYN_ROOT_DIR', $bedrockRoot);

$autoload = ZAVYN_ROOT_DIR . '/vendor/autoload.php';

if (is_readable($autoload)) {
    require_once $autoload;
} else {
    add_action('admin_notices', static function () use ($autoload) {
        echo '<div class="notice notice-error"><p>';
        echo '<strong>Zavyn Core:</strong> ';
        echo esc_html__('Composer autoload not found.', 'zavyn-core') . ' ';
        echo '<code>' . esc_html($autoload) . '</code>';
        echo '</p></div>';
    });
    return;
}

// -----------------------------------------------------------------------------
// Minimal compatibility checks
// -----------------------------------------------------------------------------
add_action('plugins_loaded', static function () {
    // PHP requirement check
    if (version_compare(PHP_VERSION, '8.1.0', '<')) {
        add_action('admin_notices', static function () {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__('Zavyn Core requires PHP 8.1 or newer.', 'zavyn-core');
            echo '</p></div>';
        });

        return;
    }

    // Load translations
    I18n::loadMuPluginTextdomain('zavyn-core', (string) ZAVYN_CORE_DIR);

    add_filter('zavyn/kernel/manifests', static function (array $providers): array {
        // 1) MU plugins: scan /wp-content/mu-plugins/*/zavyn.manifest.php
        $providers[] = WP_CONTENT_DIR . '/mu-plugins';

        // 2) Normal plugins: only active ones, but return manifest FILE PATHS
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

            // Deduplicate just in case
            return array_values(array_unique($files));
        };

        // 3) Deduplicate string providers (paths) at top level too
        $out = [];
        $seen = [];
        foreach ($providers as $p) {
            if (is_string($p)) {
                $key = wp_normalize_path($p);
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $out[] = $p;
            } else {
                // keep callables/other providers in order
                $out[] = $p;
            }
        }

        return $out;
    }, 10, 1);

    // Boot the framework
    if (class_exists(Kernel::class)) {
        add_action('zavyn/kernel/register_modules', [RegisterCoreModules::class, 'register'], 1);

        Kernel::instance()->boot();

        if (!did_action('zavyn/core/init')) {
            do_action('zavyn/core/init');
        }

        return;
    }

    // Fallback notice if autoload/class is missing
    add_action('admin_notices', static function () {
        echo '<div class="notice notice-error"><p>';
        echo esc_html__('Zavyn Core failed to boot (missing autoload or Zavyn\\Core\\Kernel). Run composer install.', 'zavyn-core');
        echo '</p></div>';
    });
}, 1);
