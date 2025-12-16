<?php
declare(strict_types=1);

namespace Zavyn\Blocks\Settings;

use Zavyn\Blocks\Acf\FieldGroups;
use Zavyn\Core\Admin\Menu;

final class ContentBuilderSettings
{
    public const OPTION = 'zavyn_blocks';
    public const GROUP_SLUG = 'zavyn_blocks';
    public const PAGE_SLUG  = 'zavyn_blocks';

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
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
                    'cb_enabled_layouts' => [],
                    'cb_enabled_fields'  => [
                        'content__lead' => 1
                    ],
                ],
            ],
        );

        add_settings_section(
            'zavyn_blocks_content_builder',
            __('Content Builder', 'zavyn-blocks'),
            static function (): void {
                echo '<p class="description">'
                    . esc_html__('Enable/disable layouts available in the Content Builder UI.', 'zavyn-blocks')
                    . '</p>';
            },
            self::PAGE_SLUG
        );

        add_settings_field(
            'zavyn_cb_enabled_fields',
            __('Enabled fields', 'zavyn-blocks'),
            [self::class, 'renderEnabledFieldsField'],
            self::PAGE_SLUG,
            'zavyn_blocks_content_builder'
        );

        add_settings_field(
            'zavyn_cb_enabled_layouts',
            __('Enabled layouts', 'zavyn-blocks'),
            [self::class, 'renderEnabledLayoutsField'],
            self::PAGE_SLUG,
            'zavyn_blocks_content_builder'
        );
    }

    public static function renderPanel(): void
    {
        echo '<section id="zavyn-panel-blocks" class="z-settings-panel">';
        echo '<div class="z-settings-sections" id="zavyn-settings-sections--blocks">';

        echo '<form method="post" action="options.php">';

        settings_fields(self::GROUP_SLUG);
        do_settings_sections(self::PAGE_SLUG);
        submit_button();

        echo '</form>';

        echo '</div>';
        echo '</section>';
    }

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        $enabled = $input['cb_enabled_layouts'] ?? [];
        if (!is_array($enabled)) {
            $enabled = [];
        }

        $enabled = array_values(array_filter($enabled, 'is_string'));
        $enabled = array_values(array_unique($enabled));

        // Keep only layouts that exist in JSON
        $choices = FieldGroups::getLayoutChoicesFromJson(); // name => label
        if (!empty($choices)) {
            $enabled = array_values(array_filter(
                $enabled,
                static fn(string $name): bool => array_key_exists($name, $choices)
            ));
        }

        $fields = $input['cb_enabled_fields'] ?? [];
        $fields = is_array($fields) ? $fields : [];

        $allowed_fields = [
            'content__lead',
        ];

        $fields_out = [];
        foreach ($allowed_fields as $k) {
            $fields_out[$k] = !empty($fields[$k]) ? 1 : 0;
        }

        return [
            'cb_enabled_layouts' => $enabled,
            'cb_enabled_fields'  => $fields_out,
        ];
    }

    public static function renderEnabledLayoutsField(): void
    {
        $opt = get_option(self::OPTION, []);
        $enabled = $opt['cb_enabled_layouts'] ?? [];
        $enabled = is_array($enabled) ? $enabled : [];

        $choices = FieldGroups::getLayoutChoicesFromJson();

        if (empty($choices)) {
            echo '<p class="description">' . esc_html__('No layouts found in ACF JSON.', 'zavyn-blocks') . '</p>';
            return;
        }

        echo '<div class="z-cb-enabled-layouts" data-z-cb-enabled-layouts="1">';

        printf(
            '<input type="hidden" name="%s[cb_enabled_layouts]" value="" />',
            esc_attr(self::OPTION)
        );

        echo '<div class="z-cb-enabled-layouts__list">';

        foreach ($choices as $name => $label) {
            $checked = in_array((string) $name, $enabled, true) ? 'checked' : '';
            printf(
                '<div class="z-cb-enabled-layouts__item">
                <span>%s</span>
                <input type="checkbox" name="%s[cb_enabled_layouts][]" id="%s" value="%s" %s />
                <label for="%s"></label>
            </div>',
                esc_html((string) $label),
                esc_attr(self::OPTION),
                esc_attr((string) $name),
                esc_attr((string) $name),
                $checked,
                esc_attr((string) $name),
            );
        }

        echo '</div>';
        echo '</div>';
    }

    public static function renderEnabledFieldsField(): void
    {
        $opt = get_option(self::OPTION, []);
        $fields = $opt['cb_enabled_fields'] ?? [];
        $fields = is_array($fields) ? $fields : [];

        echo '<div class="z-cb-enabled-fields" data-z-cb-enabled-fields="1">';

        printf(
            '<input type="hidden" name="%s[cb_enabled_fields][content__lead]" value="0" />',
            esc_attr(self::OPTION)
        );

        echo '<div class="z-cb-enabled-layouts__list content-lead">';

        printf('<div class="z-cb-group__header"><h3 class="z-cb-group__title">Content Lead</h3></div>');

        $checked = !empty($fields['content__lead']) ? 'checked' : '';
        printf(
            '<div class="z-cb-enabled-layouts__item">
        <span>%s</span>
        <input type="checkbox"
               name="%s[cb_enabled_fields][content__lead]"
               id="content__lead"
               value="1" %s />
        <label for="content__lead"></label>
    </div>',
            esc_html__('Lead', 'zavyn-blocks'),
            esc_attr(self::OPTION),
            $checked
        );

        echo '</div>';
        echo '</div>';
    }
}
