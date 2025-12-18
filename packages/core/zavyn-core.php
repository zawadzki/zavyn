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

if (! defined('ABSPATH')) {
    exit;
}

// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
const ZAVYN_CORE_VERSION = '0.1.0';
const ZAVYN_CORE_FILE = __FILE__;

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
    \Zavyn\Core\Support\I18n::loadMuPluginTextdomain('zavyn-core', (string) ZAVYN_CORE_DIR);

    // Boot the framework
    if (class_exists(\Zavyn\Core\Kernel::class)) {
        add_action('zavyn/kernel/register_modules', [\Zavyn\Core\Modules\RegisterCoreModules::class, 'register'], 1);

        \Zavyn\Core\Kernel::boot();

        if (!did_action('zavyn/core/init')) {
            do_action('zavyn/core/init');
        }

        return;
    }

    // Fallback notice if autoload/class is missing
    add_action('admin_notices', static function () {
        echo '<div class="notice notice-error"><p>';
        echo esc_html__('Zavyn Core failed to boot (missing autoload or Zavyn\\Core\\App). Run composer install.', 'zavyn-core');
        echo '</p></div>';
    });
}, 1);
