<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Settings;

use Zavyn\ContentBuilder\Package;
use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Support\Hooks;

final class ContentBuilderSettings
{
    public const DEFAULTS = [
        'cb_enabled_post_types'   => ['news', 'post', 'page'],
        'cb_layouts_by_post_type' => [],
        'cb_fields_by_post_type'  => [],
    ];

    public static function register(Hooks $hooks): void
    {
        $hooks->action(Package::ID, 'admin_init', [self::class, 'registerSettings'], 10, 0);
        $hooks->filter(Package::ID, 'zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
        $hooks->action(Package::ID, 'zavyn/admin/settings/panels', [self::class, 'renderPanel'], 20, 0);
    }

    public static function registerSettings(): void
    {
        register_setting(
            Package::GROUP_SLUG,
            Package::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [ContentBuilderSettingsFields::class, 'sanitize'],
                'default'           => self::DEFAULTS,
            ]
        );

        add_settings_section(
            Package::SECTION_ID,
            __('Content Builder', Package::TD),
            static function (): void {
                echo '<p class="description">' .
                    esc_html__('Control panel for blocks availability customizable per post type.', Package::TD) .
                    '</p>';
            },
            Package::PAGE_SLUG
        );

        add_settings_field(
            'zavyn_cb_enabled_post_types',
            __('Enabled post types', Package::TD),
            [ContentBuilderSettingsFields::class, 'renderEnabledPostTypesField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'zavyn_cb_per_post_type',
            __('Per post type', Package::TD),
            [ContentBuilderSettingsFields::class, 'renderPerPostTypeToggles'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );
    }

    public static function registerTab(array $tabs): array
    {
        $tabs['content-builder'] = [
            'label' => esc_html__('Content Builder', Package::TD),
            'panel' => 'zavyn-panel-content-builder',
        ];
        return $tabs;
    }

    public static function renderPanel(): void
    {
        if (!Capabilities::canManageZavyn()) {
            echo '<p class="description">' .
                esc_html__('You do not have permission to manage Zavyn settings.', Package::TD) .
                '</p>';
            return;
        }

        echo '<section id="zavyn-panel-content-builder" class="z-settings-panel" role="tabpanel" tabindex="0">';
        echo '<div class="z-settings-sections" id="zavyn-settings-sections--content-builder">';
        echo '<form method="post" action="options.php">';

        settings_fields(Package::GROUP_SLUG);
        SettingsRenderer::renderSection(Package::PAGE_SLUG, Package::SECTION_ID);
        submit_button();

        echo '</form>';
        echo '</div>';
        echo '</section>';
    }
}
