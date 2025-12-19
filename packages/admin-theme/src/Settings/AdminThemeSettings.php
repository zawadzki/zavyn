<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Settings;

use Zavyn\AdminTheme\Package;
use Zavyn\AdminTheme\Support\Assets;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Support\Hooks;

final class AdminThemeSettings
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(Package::ID, 'admin_init', [self::class, 'registerSettings'], 10, 0);
        $hooks->action(Package::ID, 'admin_enqueue_scripts', [self::class, 'enqueueSettingsAssets'], 20, 1);
        $hooks->filter(Package::ID, 'zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
        $hooks->action(Package::ID, 'zavyn/admin/settings/panels', [self::class, 'renderPanel'], 10, 0);
    }

    public static function registerSettings(): void
    {
        register_setting(
            Package::GROUP_SLUG,
            Package::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [AdminThemeSettingsFields::class, 'sanitize'],
                'default'           => Package::DEFAULTS,
            ]
        );

        add_settings_section(
            Package::SECTION_ID,
            esc_html__('Admin Theme', Package::TD),
            static function (): void {
                echo '<p class="description">' .
                    esc_html__('WP Admin changes for styles and other variables.', Package::TD) .
                    '</p>';
            },
            Package::PAGE_SLUG
        );

        add_settings_field(
            'zavyn_admin_theme_accent',
            esc_html__('For dark background', Package::TD),
            [AdminThemeSettingsFields::class, 'renderAccentField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'zavyn_admin_theme_latte_accent',
            esc_html__('For light background color', Package::TD),
            [AdminThemeSettingsFields::class, 'renderLatteAccentField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'login_logo_id',
            esc_html__('Admin screen logo', Package::TD),
            [AdminThemeSettingsFields::class, 'renderLoginLogoField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            ['label_for' => 'login_logo_id']
        );
    }

    public static function registerTab(array $tabs): array
    {
        $tabs['admin-theme'] = [
            'label' => esc_html__('Admin theme', Package::TD),
            'panel' => 'zavyn-panel-admin-theme',
        ];
        return $tabs;
    }

    public static function renderPanel(): void
    {
        if (!Capabilities::canManageZavyn()) {
            echo '<p class="description">' . esc_html__('You do not have permission to manage Zavyn settings.', Package::TD) . '</p>';
            return;
        }

        echo '<section id="zavyn-panel-admin-theme" class="z-panel z-settings-panel" role="tabpanel" tabindex="0">';
        echo '<div id="zavyn-settings-sections--admin-theme" class="z-settings-sections">';
        echo '<form method="post" action="options.php">';

        settings_fields(Package::GROUP_SLUG);
        SettingsRenderer::renderSection(Package::PAGE_SLUG, Package::SECTION_ID);
        submit_button();

        echo '</form>';
        echo '</div>';
        echo '</section>';
    }

    public static function enqueueSettingsAssets(string $hook): void
    {
        if ($hook !== 'toplevel_page_zavyn' || !Screen::isZavynSettingsPage()) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        wp_enqueue_script(
            'zavyn-admin-theme-accent-settings',
            Assets::url('assets/dist/js/accent-settings.js'),
            ['wp-color-picker', 'jquery'],
            null,
            true
        );

        wp_enqueue_media();
        wp_enqueue_script(
            'zavyn-admin-theme-media-settings',
            Assets::url('assets/dist/js/media-settings.js'),
            ['jquery', 'media-editor'],
            null,
            true
        );
    }
}
