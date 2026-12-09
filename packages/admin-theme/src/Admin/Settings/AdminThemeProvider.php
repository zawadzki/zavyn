<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Admin\Settings;

use Zavyn\AdminTheme\Package as AdminThemePackage;
use Zavyn\AdminTheme\Support\Assets as AdminThemeAssets;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Admin\Settings\Contracts\SettingsProvider;
use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\Section;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;
use Zavyn\Core\Admin\Settings\Schema\DTO\Tab;

final class AdminThemeProvider implements SettingsProvider
{
    public static function settings(): SettingsMeta
    {
        return new SettingsMeta(
            option: AdminThemePackage::OPTION,
            group: AdminThemePackage::GROUP_SLUG,
            page: AdminThemePackage::PAGE_SLUG,
            defaults: AdminThemePackage::DEFAULTS,
            sanitize: [AdminThemeSanitizer::class, 'sanitize'],
            panelId: 'zavyn-panel-admin-theme'
        );
    }

    public static function tabs(): array
    {
        return [
            new Tab(
                id: 'admin-theme',
                label: esc_html__('Admin theme', AdminThemePackage::TD),
                priority: 20,
                panelId: 'zavyn-panel-admin-theme'
            ),
        ];
    }

    public static function sections(): array
    {
        return [
            new Section(
                id: AdminThemePackage::SECTION_ID,
                tabId: 'admin-theme',
                title: esc_html__('Admin Theme', AdminThemePackage::TD),
                description: esc_html__('WP Admin changes for styles and other variables.', AdminThemePackage::TD),
                priority: 10
            ),
        ];
    }

    public static function fields(): array
    {
        return [
            // Accent
            new Field(
                id: 'accent',
                sectionId: AdminThemePackage::SECTION_ID,
                label: esc_html__('For dark background', AdminThemePackage::TD),
                type: 'color_picker',
                default: (string) AdminThemePackage::DEFAULTS['accent'],
                args: [
                    'class'            => 'zavyn-color',
                    'filter_key'       => 'accent_filter',
                    'filter_target_id' => 'zavyn-accent-filter',
                    'vars_help'        => esc_html__('CSS vars:', AdminThemePackage::TD)
                        . ' <code>--accent</code>, <code>--accent-filter</code>',
                ],
                priority: 10
            ),

            // Latte accent
            new Field(
                id: 'latte_accent',
                sectionId: AdminThemePackage::SECTION_ID,
                label: esc_html__('For light background', AdminThemePackage::TD),
                type: 'color_picker',
                default: (string) AdminThemePackage::DEFAULTS['latte_accent'],
                args: [
                    'class'            => 'zavyn-color',
                    'filter_key'       => 'latte_accent_filter',
                    'filter_target_id' => 'zavyn-latte-accent-filter',
                    'vars_help'        => esc_html__('CSS vars:', AdminThemePackage::TD)
                        . ' <code>--latte-accent</code>, <code>--latte-accent-filter</code>',
                ],
                priority: 20
            ),

            // Login logo
            new Field(
                id: 'login_logo_id',
                sectionId: AdminThemePackage::SECTION_ID,
                label: esc_html__('Admin screen logo', AdminThemePackage::TD),
                type: 'media_image',
                default: (int) AdminThemePackage::DEFAULTS['login_logo_id'],
                args: [
                    'title'        => esc_attr__('Select login logo', AdminThemePackage::TD),
                    'button'       => esc_attr__('Use this logo', AdminThemePackage::TD),
                    'upload_label' => esc_html__('Upload logo', AdminThemePackage::TD),
                    'remove_label' => esc_html__('Remove', AdminThemePackage::TD),
                    'desc'         => esc_html__('Logo that appears during login screen.', AdminThemePackage::TD),
                    'input_id'     => 'login_logo_id',
                ],
                priority: 30
            ),

            // Default avatar
            new Field(
                id: 'default_avatar_id',
                sectionId: AdminThemePackage::SECTION_ID,
                label: esc_html__('Default avatar', AdminThemePackage::TD),
                type: 'media_image',
                default: (int) AdminThemePackage::DEFAULTS['default_avatar_id'],
                args: [
                    'title'        => esc_attr__('Select default avatar', AdminThemePackage::TD),
                    'button'       => esc_attr__('Use this avatar', AdminThemePackage::TD),
                    'upload_label' => esc_html__('Choose avatar', AdminThemePackage::TD),
                    'remove_label' => esc_html__('Remove', AdminThemePackage::TD),
                    'desc'         => esc_html__('Used when a user has no avatar (or forced for all users if enabled).', AdminThemePackage::TD),
                    'input_id'     => 'default_avatar_id',
                    'inline_toggle' => [
                        'id'    => 'default_avatar_force',
                        'label' => esc_html__('Use for every user', AdminThemePackage::TD),
                        'ui'    => 'sm',
                    ],
                ],
                priority: 40
            ),

            new Field(
                id: 'default_admin_footer',
                sectionId: AdminThemePackage::SECTION_ID,
                label: __('Admin footer text', AdminThemePackage::TD),
                type: 'text',
                default: (int) AdminThemePackage::DEFAULTS['default_admin_footer'],
                args: [
                    'help'  => __('Custom footer HTML. Leave empty to keep WordPress default.', AdminThemePackage::TD),
                ],
                priority: 50
            ),

            new Field(
                id: 'white_label',
                sectionId: AdminThemePackage::SECTION_ID,
                label: __('White-label (Pro)', AdminThemePackage::TD),
                type: 'toggle',
                default: (int) AdminThemePackage::DEFAULTS['white_label'],
                args: [
                    'help' => __('Hides the plugin branding in wp-admin: the menu and page names, the logo link, the footer credit and the first-run notice. Needs an active Pro licence.', AdminThemePackage::TD),
                    'desc' => __('Hides the plugin branding in wp-admin: the menu and page names, the logo link, the footer credit and the first-run notice. Needs an active Pro licence.', AdminThemePackage::TD),
                ],
                priority: 60
            ),

            new Field(
                id: 'white_label_name',
                sectionId: AdminThemePackage::SECTION_ID,
                label: __('White-label menu name', AdminThemePackage::TD),
                type: 'text',
                default: (string) AdminThemePackage::DEFAULTS['white_label_name'],
                args: [
                    'help' => __('The menu and page name while white-label is on. Leave empty for "Site settings".', AdminThemePackage::TD),
                ],
                priority: 70
            ),

            new Field(
                id: 'simplified_menu_roles',
                sectionId: AdminThemePackage::SECTION_ID,
                label: __('Simplified menu roles (Agency)', AdminThemePackage::TD),
                type: 'text',
                default: (string) AdminThemePackage::DEFAULTS['simplified_menu_roles'],
                args: [
                    'help' => __('Comma-separated roles that can manage the site, for example administrator or a custom client-admin role. Users with one of these roles do not see the plugin settings and Debug menus; listing administrator hides them from you too. The settings stay at wp-admin/admin.php?page=zavyn. Needs an Agency licence.', AdminThemePackage::TD),
                ],
                priority: 80
            ),
        ];
    }

    public static function enqueueAssets(string $hook): void
    {
        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        AdminThemeAssets::enqueueScript(
            'zavyn-admin-theme-accent-settings',
            'assets/dist/js/accent-settings.js',
            ['wp-color-picker', 'jquery']
        );

        wp_enqueue_media();

        AdminThemeAssets::enqueueScript(
            'zavyn-admin-theme-media-settings',
            'assets/dist/js/media-settings.js',
            ['jquery', 'media-editor']
        );
    }
}
