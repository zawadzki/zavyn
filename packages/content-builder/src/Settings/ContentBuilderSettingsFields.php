<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Settings;

use Zavyn\ContentBuilder\Package;
use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\Core\Admin\Settings\SettingsRegistry;

final class ContentBuilderSettingsFields
{
    private const ALLOWED_FIELDS = [
        'content__lead',
    ];

    /** @return array<string,mixed> */
    private static function opt(): array
    {
        // defaults are merged by SettingsRegistry
        return SettingsRegistry::all(Package::KEY);
    }

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Preserve unknown keys + preserve per-post-type config
        $existing = get_option(Package::OPTION, []);
        $existing = is_array($existing) ? $existing : [];

        // Enabled post types
        $postTypes = $input['cb_enabled_post_types'] ?? [];
        if (is_string($postTypes)) {
            $postTypes = $postTypes !== '' ? [$postTypes] : [];
        }
        $postTypes = is_array($postTypes) ? $postTypes : [];
        $postTypes = array_values(array_filter(array_map(
            static fn($v) => is_string($v) ? sanitize_key($v) : '',
            $postTypes
        )));

        $available = self::availablePostTypeNames();
        $postTypes = array_values(array_filter(
            $postTypes,
            static fn(string $pt): bool => isset($available[$pt])
        ));

        // Layout choices from JSON
        $choices = FieldGroups::getLayoutChoicesFromJson(); // [name => label]

        // Existing maps (so we don't wipe other post types)
        $existingLayouts = $existing['cb_layouts_by_post_type'] ?? [];
        $existingLayouts = is_array($existingLayouts) ? $existingLayouts : [];

        $existingFields = $existing['cb_fields_by_post_type'] ?? [];
        $existingFields = is_array($existingFields) ? $existingFields : [];

        // Submitted maps
        $layoutsMap = $input['cb_layouts_by_post_type'] ?? [];
        $layoutsMap = is_array($layoutsMap) ? $layoutsMap : [];

        $fieldsMap = $input['cb_fields_by_post_type'] ?? [];
        $fieldsMap = is_array($fieldsMap) ? $fieldsMap : [];

        // Build sanitized updates only for enabled post types
        $layoutsUpdates = [];
        $fieldsUpdates  = [];

        foreach ($postTypes as $pt) {
            // Layouts for pt. Hidden input may submit "".
            $enabled = $layoutsMap[$pt] ?? [];
            if (is_string($enabled)) {
                $enabled = []; // hidden "" treat as none selected
            }
            $enabled = is_array($enabled) ? $enabled : [];
            $enabled = array_values(array_unique(array_values(array_filter(
                $enabled,
                static fn($v): bool => is_string($v) && $v !== ''
            ))));

            if ($choices !== []) {
                $enabled = array_values(array_filter(
                    $enabled,
                    static fn(string $name): bool => array_key_exists($name, $choices)
                ));
            }

            $layoutsUpdates[$pt] = $enabled;

            // Fields toggles for pt
            $fields = $fieldsMap[$pt] ?? [];
            $fields = is_array($fields) ? $fields : [];

            $ptOut = [];
            foreach (self::ALLOWED_FIELDS as $k) {
                $ptOut[$k] = !empty($fields[$k]) ? 1 : 0;
            }

            $fieldsUpdates[$pt] = $ptOut;
        }

        // Merge updates into existing maps
        $layoutsOut = $existingLayouts;
        foreach ($layoutsUpdates as $pt => $enabled) {
            $layoutsOut[$pt] = $enabled;
        }

        $fieldsOut = $existingFields;
        foreach ($fieldsUpdates as $pt => $ptFields) {
            $fieldsOut[$pt] = $ptFields;
        }

        $out = [
            'cb_enabled_post_types'   => $postTypes,
            'cb_layouts_by_post_type' => $layoutsOut,
            'cb_fields_by_post_type'  => $fieldsOut,
        ];

        return array_merge($existing, $out);
    }

    public static function renderPerPostTypeToggles(): void
    {
        $enabledPts = self::getEnabledPostTypes();
        if ($enabledPts === []) {
            echo '<p class="z-notice z-warn description">' . esc_html__('Enable at least one post type above.', Package::TD) . '</p>';
            return;
        }

        $choices = FieldGroups::getLayoutChoicesFromJson();
        if ($choices === []) {
            echo '<p class="z-notice z-error description">' . esc_html__('No layouts found in ACF JSON.', Package::TD) . '</p>';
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

            // Fields toggles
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
            '<input type="hidden" name="%s[cb_enabled_post_types][]" value="" />',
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
        $opt = self::opt();

        $pts = $opt['cb_enabled_post_types'] ?? [];
        $pts = is_array($pts) ? $pts : [];

        $pts = array_values(array_filter(array_map('sanitize_key', $pts)));

        $available = self::availablePostTypeNames();
        return array_values(array_filter($pts, static fn(string $pt): bool => isset($available[$pt])));
    }

    /** @return list<string> */
    public static function getEnabledLayoutsForPostType(string $postType): array
    {
        $opt = self::opt();
        $map = $opt['cb_layouts_by_post_type'] ?? [];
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

    /** @return ?list<string> Null = not configured; [] = configured to none */
    public static function getLayoutsSelectionForPostType(string $postType): ?array
    {
        $opt = self::opt();
        $map = $opt['cb_layouts_by_post_type'] ?? [];
        $map = is_array($map) ? $map : [];

        if (!array_key_exists($postType, $map)) {
            return null; // not configured
        }

        $enabled = $map[$postType];
        $enabled = is_array($enabled) ? $enabled : [];
        $enabled = array_values(array_filter($enabled, 'is_string'));

        $choices = FieldGroups::getLayoutChoicesFromJson();
        if ($choices !== []) {
            $enabled = array_values(array_filter(
                $enabled,
                static fn(string $name): bool => $name !== '' && array_key_exists($name, $choices)
            ));
        }

        return $enabled;
    }

    /** @return array<string,int> */
    public static function getEnabledFieldsForPostType(string $postType): array
    {
        $opt = self::opt();
        $map = $opt['cb_fields_by_post_type'] ?? [];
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
