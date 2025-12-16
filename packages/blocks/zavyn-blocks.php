<?php
/**
 * Plugin Name:       Zavyn Blocks
 * Description:       ACF-powered content builder module for Zavyn.
 * Version:           0.1.0
 * Author:            Zawdam
 * Text Domain:       zavyn-blocks
 * Requires PHP:      8.1
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('ZAVYN_BLOCKS_FILE')) {
    define('ZAVYN_BLOCKS_FILE', __FILE__);
}

if (!defined('ZAVYN_BLOCKS_DIR')) {
    define('ZAVYN_BLOCKS_DIR', plugin_dir_path(__FILE__));
    add_filter('acf/settings/load_json', ['Zavyn\\Blocks\\Acf\\FieldGroups', 'addJsonLoadPaths']);
    add_filter('acf/settings/save_json', ['Zavyn\\Blocks\\Acf\\FieldGroups', 'setJsonSavePath']);
}

if (!defined('ZAVYN_BLOCKS_VERSION')) {
    define('ZAVYN_BLOCKS_VERSION', '0.1.0');
}

if (!defined('ZAVYN_BLOCKS_URL')) {
    define('ZAVYN_BLOCKS_URL', content_url('plugins/zavyn-blocks/'));
}

$defer = static function (): void {
    // If Core still isn't loaded, show notice
    if (!defined('ZAVYN_CORE_VERSION')) {
        add_action('admin_notices', static function () {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__('Zavyn Blocks requires Zavyn Core to be active.', 'zavyn-blocks');
            echo '</p></div>';
        });
        return;
    }

    add_action('plugins_loaded', static function () {
        load_plugin_textdomain(
            'zavyn-blocks',
            false,
            dirname(plugin_basename(ZAVYN_BLOCKS_FILE)) . '/languages'
        );
    }, 1);

    add_action('zavyn/core/init', static function () {
        \Zavyn\Blocks\Plugin::boot();
    });
};

// If Core isn't ready yet, wait until MU plugins are done loading
if (!defined('ZAVYN_CORE_VERSION')) {
    add_action('muplugins_loaded', $defer, 20);
    return;
}

$defer();
