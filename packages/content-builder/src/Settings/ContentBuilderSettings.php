<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Settings;

use Zavyn\ContentBuilder\Package;
use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Core\Services\Capabilities;
use Zavyn\ContentBuilder\Acf\FieldGroups;

final class ContentBuilderSettings
{
    private const DEFAULTS = [
        'cb_enabled_post_types'   => ['news', 'post', 'page'],
        'cb_layouts_by_post_type' => [],
        'cb_fields_by_post_type'  => [],
    ];

    private const ALLOWED_FIELDS = [
        'content__lead',
    ];

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_filter('zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
        add_action('zavyn/admin/settings/panels', [self::class, 'renderPanel'], 20);
    }

    public static function registerSettings(): void
    {
        register_setting(
            Package::GROUP_SLUG,
            Package::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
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
            [self::class, 'renderEnabledPostTypesField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'zavyn_cb_per_post_type',
            __('Per post type', Package::TD),
            [self::class, 'renderPerPostTypeToggles'],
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

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Enabled post types
        $postTypes = $input['cb_enabled_post_types'] ?? [];
        $postTypes = is_array($postTypes) ? $postTypes : [];
        $postTypes = array_values(array_filter(array_map('sanitize_key', $postTypes)));

        $available = self::availablePostTypeNames();
        $postTypes = array_values(array_filter(
            $postTypes,
            static fn(string $pt): bool => isset($available[$pt])
        ));

        // Per-post-type layouts
        $layoutsMap = $input['cb_layouts_by_post_type'] ?? [];
        $layoutsMap = is_array($layoutsMap) ? $layoutsMap : [];

        $choices = FieldGroups::getLayoutChoicesFromJson(); // [name => label]

        $layoutsOut = [];
        foreach ($postTypes as $pt) {
            $enabled = $layoutsMap[$pt] ?? [];
            $enabled = is_array($enabled) ? $enabled : [];
            $enabled = array_values(array_unique(array_values(array_filter($enabled, 'is_string'))));

            if ($choices !== []) {
                $enabled = array_values(array_filter(
                    $enabled,
                    static fn(string $name): bool => array_key_exists($name, $choices)
                ));
            }

            $layoutsOut[$pt] = $enabled;
        }

        // Per-post-type fields
        $fieldsMap = $input['cb_fields_by_post_type'] ?? [];
        $fieldsMap = is_array($fieldsMap) ? $fieldsMap : [];

        $fieldsOut = [];
        foreach ($postTypes as $pt) {
            $fields = $fieldsMap[$pt] ?? [];
            $fields = is_array($fields) ? $fields : [];

            $ptOut = [];
            foreach (self::ALLOWED_FIELDS as $k) {
                $ptOut[$k] = !empty($fields[$k]) ? 1 : 0;
            }

            $fieldsOut[$pt] = $ptOut;
        }

        return [
            'cb_enabled_post_types'   => $postTypes,
            'cb_layouts_by_post_type' => $layoutsOut,
            'cb_fields_by_post_type'  => $fieldsOut,
        ];
    }

    public static function renderPerPostTypeToggles(): void
    {
        $enabledPts = self::getEnabledPostTypes();
        if ($enabledPts === []) {
            echo '<p class="description">' . esc_html__('Enable at least one post type above.', Package::TD) . '</p>';
            return;
        }

        $choices = FieldGroups::getLayoutChoicesFromJson();
        if ($choices === []) {
            echo '<p class="description">' . esc_html__('No layouts found in ACF JSON.', Package::TD) . '</p>';
            return;
        }

        $postTypeObjs = get_post_types(['public' => true, 'show_ui' => true], 'objects');

        echo '<div class="z-cb-by-post-type" data-z-cb-by-post-type="1">';

        foreach ($enabledPts as $pt) {
            $label = isset($postTypeObjs[$pt]) ? (string) $postTypeObjs[$pt]->labels->singular_name : $pt;

            $fieldsEnabled  = self::getEnabledFieldsForPostType($pt);
            $layoutsEnabled = self::getEnabledLayoutsForPostType($pt);

            echo '<div class="z-cb-group">';
            echo '<div class="z-cb-group__header"><h3 class="z-cb-group__title">' .
                esc_html($label) . ' <code>(' . esc_html($pt) . ')</code>' .
                '</h3></div>';

            // Fields toggle(s)
            foreach (self::ALLOWED_FIELDS as $fieldKey) {
                printf(
                    '<input type="hidden" name="%s[cb_fields_by_post_type][%s][%s]" value="0" />',
                    esc_attr(Package::OPTION),
                    esc_attr($pt),
                    esc_attr($fieldKey)
                );

                $checked = !empty($fieldsEnabled[$fieldKey]) ? 'checked' : '';
                $id      = 'cb_' . $pt . '_' . $fieldKey;

                printf(
                    '<div class="z-checkbox__item">
                        <span>%s</span>
                        <input type="checkbox" name="%s[cb_fields_by_post_type][%s][%s]" id="%s" value="1" %s />
                        <label for="%s"></label>
                    </div>',
                    esc_html($fieldKey === 'content__lead' ? __('Content Lead', Package::TD) : $fieldKey),
                    esc_attr(Package::OPTION),
                    esc_attr($pt),
                    esc_attr($fieldKey),
                    esc_attr($id),
                    $checked,
                    esc_attr($id)
                );
            }

            printf(
                '<input type="hidden" name="%s[cb_layouts_by_post_type][%s]" value="" />',
                esc_attr(Package::OPTION),
                esc_attr($pt)
            );

            echo '<div class="z-cb-enabled-layouts__list">';

            foreach ($choices as $name => $layoutLabel) {
                $checked = in_array((string) $name, $layoutsEnabled, true) ? 'checked' : '';
                $id      = 'cb_' . $pt . '_layout_' . $name;

                printf(
                    '<div class="z-checkbox__item">
                        <span>%s</span>
                        <input type="checkbox" name="%s[cb_layouts_by_post_type][%s][]" id="%s" value="%s" %s />
                        <label for="%s"></label>
                    </div>',
                    esc_html((string) $layoutLabel),
                    esc_attr(Package::OPTION),
                    esc_attr($pt),
                    esc_attr($id),
                    esc_attr((string) $name),
                    $checked,
                    esc_attr($id)
                );
            }

            echo '</div>';
            echo '</div>';
        }

        echo '</div>';
    }

    public static function renderEnabledPostTypesField(): void
    {
        $enabled = self::getEnabledPostTypes();
        $postTypes = get_post_types(['public' => true, 'show_ui' => true], 'objects');
        unset($postTypes['attachment']);

        echo '<div class="z-cb-enabled-post-types" data-z-cb-enabled-post-types="1">';

        printf(
            '<input type="hidden" name="%s[cb_enabled_post_types]" value="" />',
            esc_attr(Package::OPTION)
        );

        echo '<div class="z-cb-enabled-layouts__list">';

        foreach ($postTypes as $pt => $obj) {
            $checked = in_array((string) $pt, $enabled, true) ? 'checked' : '';
            $id = 'zavyn_cb_pt_' . (string) $pt;

            printf(
                '<div class="z-checkbox__item">
                    <span>%s <code>(%s)</code></span>
                    <input type="checkbox" name="%s[cb_enabled_post_types][]" id="%s" value="%s" %s />
                    <label for="%s"></label>
                </div>',
                esc_html((string) $obj->labels->singular_name),
                esc_html((string) $pt),
                esc_attr(Package::OPTION),
                esc_attr($id),
                esc_attr((string) $pt),
                $checked,
                esc_attr($id)
            );
        }

        echo '</div>';
        echo '</div>';
    }

    /** @return array<string, string> */
    private static function availablePostTypeNames(): array
    {
        $names = get_post_types(['public' => true, 'show_ui' => true], 'names');
        unset($names['attachment']);
        return is_array($names) ? $names : [];
    }

    /** @return list<string> */
    public static function getEnabledPostTypes(): array
    {
        $opt = get_option(Package::OPTION, self::DEFAULTS);

        $pts = is_array($opt) ? ($opt['cb_enabled_post_types'] ?? []) : [];
        $pts = is_array($pts) ? $pts : [];

        $pts = array_values(array_filter(array_map('sanitize_key', $pts)));

        // keep only valid post types (avoid stale option values)
        $available = self::availablePostTypeNames();
        return array_values(array_filter($pts, static fn(string $pt): bool => isset($available[$pt])));
    }

    /** @return list<string> */
    public static function getEnabledLayoutsForPostType(string $postType): array
    {
        $opt = get_option(Package::OPTION, self::DEFAULTS);
        $map = is_array($opt) ? ($opt['cb_layouts_by_post_type'] ?? []) : [];
        $map = is_array($map) ? $map : [];

        $enabled = $map[$postType] ?? [];
        $enabled = is_array($enabled) ? $enabled : [];
        $enabled = array_values(array_filter($enabled, 'is_string'));

        $choices = FieldGroups::getLayoutChoicesFromJson();
        if ($choices !== []) {
            $enabled = array_values(array_filter(
                $enabled,
                static fn(string $name): bool => array_key_exists($name, $choices)
            ));
        }

        return $enabled;
    }

    /** @return array<string,int> */
    public static function getEnabledFieldsForPostType(string $postType): array
    {
        $opt = get_option(Package::OPTION, self::DEFAULTS);
        $map = is_array($opt) ? ($opt['cb_fields_by_post_type'] ?? []) : [];
        $map = is_array($map) ? $map : [];

        $fields = $map[$postType] ?? [];
        $fields = is_array($fields) ? $fields : [];

        return [
            'content__lead' => !empty($fields['content__lead']) ? 1 : 0,
        ];
    }

    public static function isEnabledForPostType(string $postType): bool
    {
        return in_array($postType, self::getEnabledPostTypes(), true);
    }
}
