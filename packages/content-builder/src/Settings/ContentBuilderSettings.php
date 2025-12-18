<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Settings;

use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Core\Services\Capabilities;
use Zavyn\ContentBuilder\Acf\FieldGroups;

final class ContentBuilderSettings
{
    public const OPTION     = 'zavyn_content_builder';
    public const GROUP_SLUG = 'zavyn_content_builder';
    public const PAGE_SLUG  = 'zavyn';
    public const SECTION_ID = 'zavyn_content_builder';

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_filter('zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
        add_action('zavyn/admin/settings/panels', [self::class, 'renderPanel'], 20);
    }

    public static function registerSettings(): void
    {
        register_setting(
            self::GROUP_SLUG,
            self::OPTION,
            [
                'type' => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
                'default' => [
                    'cb_enabled_post_types' => ['news','post','page'],
                    'cb_layouts_by_post_type' => [],
                    'cb_fields_by_post_type' => [],
                ],
            ],
        );

        add_settings_section(
            self::SECTION_ID,
            __('Content Builder', 'zavyn-content-builder'),
            static function (): void {
                echo '<p class="description">'
                    . esc_html__('Control panel for blocks availability customizable per post type.', 'zavyn-content-builder')
                    . '</p>';
            },
            self::PAGE_SLUG
        );

        add_settings_field(
            'zavyn_cb_enabled_post_types',
            __('Enabled post types', 'zavyn-content-builder'),
            [self::class, 'renderEnabledPostTypesField'],
            self::PAGE_SLUG,
            self::SECTION_ID
        );

        add_settings_field(
            'zavyn_cb_per_post_type',
            __('Per post type', 'zavyn-content-builder'),
            [self::class, 'renderPerPostTypeToggles'],
            self::PAGE_SLUG,
            self::SECTION_ID
        );
    }

    public static function registerTab(array $tabs): array
    {
        $tabs['content-builder'] = [
            'label' => esc_html__('Content Builder', 'zavyn-content-builder'),
            'panel' => 'zavyn-panel-content-builder',
        ];
        return $tabs;
    }

    public static function renderPanel(): void
    {
        if (!Capabilities::canManageZavyn()) {
            echo '<p class="description">' . esc_html__('You do not have permission to manage Zavyn settings.', 'zavyn-content-builder') . '</p>';
            return;
        }
        echo '<section id="zavyn-panel-content-builder" class="z-settings-panel" role="tabpanel" tabindex="0">';
        echo '<div class="z-settings-sections" id="zavyn-settings-sections--content-builder">';

        echo '<form method="post" action="options.php">';

        settings_fields(self::GROUP_SLUG);
        SettingsRenderer::renderSection(self::PAGE_SLUG, self::SECTION_ID);
        submit_button();

        echo '</form>';

        echo '</div>';
        echo '</section>';
    }

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Enabled post types
        $post_types = $input['cb_enabled_post_types'] ?? [];
        $post_types = is_array($post_types) ? $post_types : [];
        $post_types = array_values(array_filter(array_map('sanitize_key', $post_types)));

        $available = get_post_types(['public' => true, 'show_ui' => true], 'names');
        unset($available['attachment']);

        $post_types = array_values(array_filter(
            $post_types,
            static fn(string $pt): bool => isset($available[$pt])
        ));

        // Per-post-type layouts
        $layouts_map = $input['cb_layouts_by_post_type'] ?? [];
        $layouts_map = is_array($layouts_map) ? $layouts_map : [];

        $choices = FieldGroups::getLayoutChoicesFromJson(); // [name => label]

        $layouts_out = [];
        foreach ($post_types as $pt) {
            $enabled = $layouts_map[$pt] ?? [];
            $enabled = is_array($enabled) ? $enabled : [];
            $enabled = array_values(array_filter($enabled, 'is_string'));
            $enabled = array_values(array_unique($enabled));

            if (!empty($choices)) {
                $enabled = array_values(array_filter(
                    $enabled,
                    static fn(string $name): bool => array_key_exists($name, $choices)
                ));
            }

            $layouts_out[$pt] = $enabled;
        }

        // Per-post-type fields
        $fields_map = $input['cb_fields_by_post_type'] ?? [];
        $fields_map = is_array($fields_map) ? $fields_map : [];

        $allowed_fields = ['content__lead'];

        $fields_out = [];
        foreach ($post_types as $pt) {
            $fields = $fields_map[$pt] ?? [];
            $fields = is_array($fields) ? $fields : [];

            $pt_out = [];
            foreach ($allowed_fields as $k) {
                $pt_out[$k] = !empty($fields[$k]) ? 1 : 0;
            }

            $fields_out[$pt] = $pt_out;
        }

        return [
            'cb_enabled_post_types'     => $post_types,
            'cb_layouts_by_post_type'   => $layouts_out,
            'cb_fields_by_post_type'    => $fields_out,
        ];
    }

    public static function renderPerPostTypeToggles(): void
    {
        $enabledPts = self::getEnabledPostTypes();
        if (empty($enabledPts)) {
            echo '<p class="description">' . esc_html__('Enable at least one post type above.', 'zavyn-content-builder') . '</p>';
            return;
        }

        $choices = FieldGroups::getLayoutChoicesFromJson();
        if (empty($choices)) {
            echo '<p class="description">' . esc_html__('No layouts found in ACF JSON.', 'zavyn-content-builder') . '</p>';
            return;
        }

        $postTypeObjs = get_post_types(['public' => true, 'show_ui' => true], 'objects');

        echo '<div class="z-cb-by-post-type" data-z-cb-by-post-type="1">';

        foreach ($enabledPts as $pt) {
            $label = isset($postTypeObjs[$pt]) ? $postTypeObjs[$pt]->labels->singular_name : $pt;

            $fieldsEnabled = self::getEnabledFieldsForPostType($pt);
            $layoutsEnabled = self::getEnabledLayoutsForPostType($pt);

            echo '<div class="z-cb-group">';
            echo '<div class="z-cb-group__header"><h3 class="z-cb-group__title">'
                . esc_html($label) . ' <code>(' . esc_html($pt) . ')</code>'
                . '</h3></div>';

            printf(
                '<input type="hidden" name="%s[cb_fields_by_post_type][%s][content__lead]" value="0" />',
                esc_attr(self::OPTION),
                esc_attr($pt)
            );

            $checked = !empty($fieldsEnabled['content__lead']) ? 'checked' : '';
            printf(
                '<div class="z-checkbox__item">
                <span>%s</span>
                <input type="checkbox" name="%s[cb_fields_by_post_type][%s][content__lead]" id="cb_%s_content__lead" value="1" %s />
                <label for="cb_%s_content__lead"></label>
             </div>',
                esc_html__('Content Lead', 'zavyn-content-builder'),
                esc_attr(self::OPTION),
                esc_attr($pt),
                esc_attr($pt),
                $checked,
                esc_attr($pt)
            );

            printf(
                '<input type="hidden" name="%s[cb_layouts_by_post_type][%s]" value="" />',
                esc_attr(self::OPTION),
                esc_attr($pt)
            );

            echo '<div class="z-cb-enabled-layouts__list">';

            foreach ($choices as $name => $layoutLabel) {
                $checked = in_array((string) $name, $layoutsEnabled, true) ? 'checked' : '';
                printf(
                    '<div class="z-checkbox__item">
                    <span>%s</span>
                    <input type="checkbox"
                           name="%s[cb_layouts_by_post_type][%s][]"
                           id="cb_%s_layout_%s"
                           value="%s" %s />
                    <label for="cb_%s_layout_%s"></label>
                 </div>',
                    esc_html( __( (string) $layoutLabel, 'zavyn-content-builder' ) ),
                    esc_attr(self::OPTION),
                    esc_attr($pt),
                    esc_attr($pt),
                    esc_attr((string) $name),
                    esc_attr((string) $name),
                    $checked,
                    esc_attr($pt),
                    esc_attr((string) $name),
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

        $postTypes = get_post_types(
            [
                'public' => true,
                'show_ui' => true,
            ],
            'objects'
        );

        unset($postTypes['attachment']);

        echo '<div class="z-cb-enabled-post-types" data-z-cb-enabled-post-types="1">';

        printf(
            '<input type="hidden" name="%s[cb_enabled_post_types]" value="" />',
            esc_attr(self::OPTION)
        );

        echo '<div class="z-cb-enabled-layouts__list">';

        foreach ($postTypes as $pt => $obj) {
            $checked = in_array((string) $pt, $enabled, true) ? 'checked' : '';

            printf(
                '<div class="z-checkbox__item">
                <span>%s <code>(%s)</code></span>
                <input type="checkbox" name="%s[cb_enabled_post_types][]" id="zavyn_cb_pt_%s" value="%s" %s />
                <label for="zavyn_cb_pt_%s"></label>
            </div>',
                esc_html((string) $obj->labels->singular_name),
                esc_html((string) $pt),
                esc_attr(self::OPTION),
                esc_attr((string) $pt),
                esc_attr((string) $pt),
                $checked,
                esc_attr((string) $pt),
            );
        }

        echo '</div>';
        echo '</div>';
    }

    public static function getEnabledPostTypes(): array
    {
        $opt = get_option(self::OPTION, []);
        $pts = $opt['cb_enabled_post_types'] ?? [];
        $pts = is_array($pts) ? $pts : [];
        return array_values(array_filter(array_map('sanitize_key', $pts)));
    }

    public static function getEnabledLayoutsForPostType(string $postType): array
    {
        $opt = get_option(self::OPTION, []);
        $map = is_array($opt) ? ($opt['cb_layouts_by_post_type'] ?? []) : [];
        $map = is_array($map) ? $map : [];

        $enabled = $map[$postType] ?? [];
        $enabled = is_array($enabled) ? $enabled : [];
        $enabled = array_values(array_filter($enabled, 'is_string'));

        // keep only layouts that still exist
        $choices = FieldGroups::getLayoutChoicesFromJson();
        if (!empty($choices)) {
            $enabled = array_values(array_filter(
                $enabled,
                static fn(string $name): bool => array_key_exists($name, $choices)
            ));
        }

        return $enabled;
    }

    public static function getEnabledFieldsForPostType(string $postType): array
    {
        $opt = get_option(self::OPTION, []);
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
