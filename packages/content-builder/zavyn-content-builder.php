<?php
/**
 * Plugin Name:       Zavyn Content Builder
 * Description:       ACF-powered content builder module for Zavyn.
 * Version:           0.1.0
 * Author:            Zawdam
 * Text Domain:       zavyn-content-builder
 * Requires PHP:      8.1
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('ZAVYN_CONTENT_BUILDER_FILE')) {
    define('ZAVYN_CONTENT_BUILDER_FILE', __FILE__);
}

if (!defined('ZAVYN_CONTENT_BUILDER_DIR')) {
    define('ZAVYN_CONTENT_BUILDER_DIR', plugin_dir_path(__FILE__));
}

if (!defined('ZAVYN_CONTENT_BUILDER_VERSION')) {
    define('ZAVYN_CONTENT_BUILDER_VERSION', '0.1.0');
}

if (!defined('ZAVYN_CONTENT_BUILDER_URL')) {
    define('ZAVYN_CONTENT_BUILDER_URL', content_url('plugins/zavyn-content-builder/'));
}

$defer = static function (): void {
    if (!defined('ZAVYN_CORE_VERSION')) {
        add_action('admin_notices', static function (): void {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__('Zavyn Content Builder requires Zavyn Core to be active.', 'zavyn-content-builder');
            echo '</p></div>';
        });
        return;
    }

    // Register into Zavyn Kernel
    add_action('zavyn/kernel/register_modules', static function (): void {
        \Zavyn\Core\Services\Modules::add(\Zavyn\ContentBuilder\ContentBuilderModule::class);
    }, 10);
};

// If Core isn't ready yet, wait until MU plugins are done loading
if (!defined('ZAVYN_CORE_VERSION')) {
    add_action('muplugins_loaded', $defer, 20);
    return;
}

$defer();
