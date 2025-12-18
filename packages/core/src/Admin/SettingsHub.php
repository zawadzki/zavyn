<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Support\Asset;

final class SettingsHub
{
    /**
     * Canonical tab keys -> panel IDs
     * Modules can add more via the filter.
     */
    public static function tabs(): array
    {
        $tabs = [];

        /**
         * @param array $tabs
         * Example:
         *  add_filter('zavyn/admin/settings/tabs', fn($tabs) => $tabs + [
         *    'admin-theme' => ['label' => 'Admin theme', 'panel' => 'zavyn-panel-admin-theme'],
         *  ]);
         */
        $tabs = apply_filters('zavyn/admin/settings/tabs', $tabs);

        // normalize
        $out = [];
        foreach ((array) $tabs as $key => $def) {
            $key = is_string($key) ? trim($key) : '';
            if ($key === '' || !is_array($def)) {
                continue;
            }
            $label = isset($def['label']) ? (string) $def['label'] : '';
            $panel = isset($def['panel']) ? (string) $def['panel'] : '';
            if ($label === '' || $panel === '') {
                continue;
            }
            $out[$key] = ['label' => $label, 'panel' => $panel];
        }

        return $out ?: $tabs;
    }

    public static function register(): void
    {
        add_action('admin_enqueue_scripts', [self::class, 'enqueue'], 20);
    }

    public static function enqueue(): void
    {
        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        Asset::enqueueCoreScript(
            'zavyn-settings-hub',
            'assets/dist/js/settings-hub.js',
            [],
            true
        );
    }

    public static function render(): void
    {
        if (!Capabilities::canManageZavyn()) {
            return;
        }

        $tabs = self::tabs();

        echo '<div class="z-wrap" data-zavyn-tabs="1">';

        echo '<div class="z-wrap-header">';
        echo '<h2 class="z-title">' . esc_html__('Settings', Package::TD) . '</h2>';
        echo '</div>';

        // Tabs (core-owned)
        echo '<nav class="z-tabs" role="tablist" aria-label="' . esc_attr__('Zavyn settings', Package::TD) . '">';
        $first = true;
        foreach ($tabs as $key => $def) {
            $panelId = $def['panel'];
            echo '<button type="button" class="z-tab" role="tab"'
                . ' data-tab="' . esc_attr($key) . '"'
                . ' aria-controls="' . esc_attr($panelId) . '"'
                . ' aria-selected="' . ($first ? 'true' : 'false') . '"'
                . '>';
            echo esc_html($def['label']);
            echo '</button>';
            $first = false;
        }
        echo '</nav>';

        // Panels (module-owned)
        do_action('zavyn/admin/settings/panels');

        echo '</div>';
    }
}
