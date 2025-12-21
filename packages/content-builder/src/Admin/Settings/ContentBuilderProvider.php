<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Admin\Settings;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;
use Zavyn\ContentBuilder\Support\Assets as ContentBuilderAssets;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Admin\Settings\Contracts\SettingsProvider;
use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\Section;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;
use Zavyn\Core\Admin\Settings\Schema\DTO\Tab;

final class ContentBuilderProvider implements SettingsProvider
{
    public static function settings(): SettingsMeta
    {
        return new SettingsMeta(
            option: ContentBuilderPackage::OPTION,
            group: ContentBuilderPackage::GROUP_SLUG,
            page: ContentBuilderPackage::PAGE_SLUG,
            defaults: ContentBuilderPackage::DEFAULTS,
            sanitize: [ContentBuilderSanitizer::class, 'sanitize'],
            panelId: 'zavyn-panel-content-builder'
        );
    }

    public static function tabs(): array
    {
        return [
            new Tab(
                id: 'content-builder',
                label: esc_html__('Content builder', ContentBuilderPackage::TD),
                priority: 30,
                panelId: 'zavyn-panel-content-builder'
            ),
        ];
    }

    public static function sections(): array
    {
        return [
            new Section(
                id: ContentBuilderPackage::SECTION_ID,
                tabId: 'content-builder',
                title: esc_html__('Content builder', ContentBuilderPackage::TD),
                description: esc_html__('Configure enabled post types and per-post-type layouts/fields.', ContentBuilderPackage::TD),
                priority: 10
            ),
        ];
    }

    public static function fields(): array
    {
        return [
            new Field(
                id: 'cb_enabled_post_types',
                sectionId: ContentBuilderPackage::SECTION_ID,
                label: esc_html__('Enabled post types', ContentBuilderPackage::TD),
                type: 'callback',
                default: null,
                args: [
                    'callback' => [ContentBuilderOptions::class, 'renderEnabledPostTypesField'],
                ],
                priority: 10
            ),

            new Field(
                id: 'cb_per_post_type_toggles',
                sectionId: ContentBuilderPackage::SECTION_ID,
                label: esc_html__('Per post type', ContentBuilderPackage::TD),
                type: 'callback',
                default: null,
                args: [
                    'callback' => [ContentBuilderOptions::class, 'renderPerPostTypeToggles'],
                ],
                priority: 20
            ),
        ];
    }

    public static function enqueueAssets(string $hook): void
    {
        if ($hook !== 'toplevel_page_zavyn' || !Screen::isZavynSettingsPage()) {
            return;
        }

        ContentBuilderAssets::enqueueScript(
            'zavyn-content-builder-settings',
            'assets/dist/js/content-builder-settings.js'
        );

        wp_localize_script('zavyn-content-builder-settings', 'ZavynContentBuilderI18n', [
            'groups' => [
                'content' => __('Content', ContentBuilderPackage::TD),
                'media'   => __('Media', ContentBuilderPackage::TD),
                'ui'      => __('UI', ContentBuilderPackage::TD),
                'files'   => __('Files', ContentBuilderPackage::TD),
                'other'   => __('Other', ContentBuilderPackage::TD),
            ],
        ]);
    }
}
