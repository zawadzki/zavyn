<?php
/**
 * Plugin Name:       Zavyn Core
 * Plugin URI:        https://zawdam.dev
 * Description:       Core framework for Zavyn suite.
 * Version:           0.1.3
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

if (!defined('ABSPATH')) {
    exit;
}

// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
const ZAVYN_CORE_VERSION = '0.1.0';

if (!defined('ZAVYN_CORE_DIR')) {
    define('ZAVYN_CORE_DIR', __DIR__);
}

// Handles symlinks + non-standard slugs
if (!defined('ZAVYN_CORE_URL')) {
    $file = wp_normalize_path(__FILE__);
    $contentDir = wp_normalize_path((string) WP_CONTENT_DIR);

    $url = '';
    if ($contentDir !== '' && str_starts_with($file, $contentDir . '/')) {
        $rel = ltrim(substr($file, strlen($contentDir)), '/');
        $url = content_url(trailingslashit(dirname($rel)));
    }

    // Fallback: classic MU path
    if ($url === '') {
        $url = content_url('mu-plugins/zavyn-core/');
    }

    define('ZAVYN_CORE_URL', $url);
}

// -----------------------------------------------------------------------------
// Composer autoload
// -----------------------------------------------------------------------------

// 0) Prefer explicit override (distribution bundle / custom setups)
$autoload = defined('ZAVYN_VENDOR_AUTOLOAD') ? (string) ZAVYN_VENDOR_AUTOLOAD : '';

// 1) If no override, detect Bedrock root before autoload exists
if ($autoload === '') {
    $abs = rtrim(ABSPATH, '/');
    $bedrockRoot = str_ends_with($abs, '/web/wp') ? dirname($abs, 2) : $abs;

    if (!defined('ZAVYN_ROOT_DIR')) {
        define('ZAVYN_ROOT_DIR', $bedrockRoot);
    }

    $autoload = rtrim((string) ZAVYN_ROOT_DIR, '/') . '/vendor/autoload.php';
}

// 2) Load autoload if present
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
