<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Admin\Settings;

use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\I18n\AcfTranslations;
use Zavyn\ContentBuilder\Package as ContentBuilderPackage;

final class ContentBuilderOptions
{
    private const ALLOWED_FIELDS = [
        'content__lead',
    ];

    /** @return array<string,mixed> */
    public static function all(): array
    {
        $opt = get_option(ContentBuilderPackage::OPTION, []);
        return is_array($opt) ? $opt : [];
    }

    /** @return list<string> */
    public static function enabledPostTypes(): array
    {
        $opt = self::all();
        $pts = $opt['cb_enabled_post_types'] ?? [];
        $pts = is_array($pts) ? $pts : [];

        $pts = array_values(array_filter(array_map(
            static fn($v) => is_string($v) ? sanitize_key($v) : '',
            $pts
        )));

        $available = self::availablePostTypeNames();
        return array_values(array_filter($pts, static fn(string $pt): bool => isset($available[$pt])));
    }

    public static function isEnabledForPostType(string $postType): bool
    {
        $postType = sanitize_key($postType);
        return in_array($postType, self::enabledPostTypes(), true);
    }

    /** @return array<string,int> */
    public static function enabledFieldsForPostType(string $postType): array
    {
        $postType = sanitize_key($postType);

        $opt = self::all();
        $map = $opt['cb_fields_by_post_type'] ?? [];
        $map = is_array($map) ? $map : [];

        $fields = $map[$postType] ?? [];
        $fields = is_array($fields) ? $fields : [];

        $out = [];
        foreach (self::ALLOWED_FIELDS as $k) {
            $out[$k] = !empty($fields[$k]) ? 1 : 0;
        }

        return $out;
    }

    /**
     * Null = not configured; [] = configured to none; [..] = configured selection
     *
     * @return ?list<string>
     */
    public static function layoutsSelectionForPostType(string $postType): ?array
    {
        $postType = sanitize_key($postType);

        $opt = self::all();
        $map = $opt['cb_layouts_by_post_type'] ?? [];
        $map = is_array($map) ? $map : [];

        if (!array_key_exists($postType, $map)) {
            return null; // not configured yet
        }

        $enabled = $map[$postType];
        $enabled = is_array($enabled) ? $enabled : [];
        $enabled = array_values(array_filter($enabled, 'is_string'));

        // Validate against current JSON choices (keys are layout names)
        $choices = FieldGroups::getLayoutChoicesFromJson();
        if ($choices !== []) {
            $enabled = array_values(array_filter(
                $enabled,
                static fn(string $name): bool => $name !== '' && array_key_exists($name, $choices)
            ));
        }

        return $enabled;
    }

    /** @return list<string> */
    public static function enabledLayoutsForPostType(string $postType): array
    {
        return self::layoutsSelectionForPostType($postType) ?? [];
    }

    public static function renderEnabledPostTypesField(): void
    {
        $enabled   = self::enabledPostTypes();
        $postTypes = get_post_types(['public' => true, 'show_ui' => true], 'objects');
        unset($postTypes['attachment']);

        echo '<div class="z-cb-enabled-post-types" data-z-cb-enabled-post-types="1">';

        // allow “empty submit” so sanitize sees the key
        printf(
            '<input type="hidden" name="%s[cb_enabled_post_types][]" value="" />',
            esc_attr(ContentBuilderPackage::OPTION)
        );

        echo '<div class="z-cb-enabled-layouts__list">';

        foreach ($postTypes as $pt => $obj) {
            $pt      = (string) $pt;
            $checked = in_array($pt, $enabled, true) ? 'checked' : '';
            $id      = 'zavyn_cb_pt_' . $pt;

            printf(
                '<div class="z-checkbox__item">
                    <span>%s <code>(%s)</code></span>
                    <input type="checkbox" name="%s[cb_enabled_post_types][]" id="%s" value="%s" %s />
                    <label for="%s"></label>
                </div>',
                esc_html((string) $obj->labels->singular_name),
                esc_html($pt),
                esc_attr(ContentBuilderPackage::OPTION),
                esc_attr($id),
                esc_attr($pt),
                $checked,
                esc_attr($id)
            );
        }

        echo '</div>';
        echo '</div>';
    }

    public static function renderPerPostTypeToggles(): void
    {
        $enabledPts = self::enabledPostTypes();
        if ($enabledPts === []) {
            echo '<p class="z-notice z-warn description">' . esc_html__('Enable at least one post type above.', ContentBuilderPackage::TD) . '</p>';
            return;
        }

        /**
         * @var array<string,array{key:string,label:string}> $choices
         */
        $choices = FieldGroups::getLayoutChoicesFromJson();
        if ($choices === []) {
            echo '<p class="z-notice z-error description">' . esc_html__('No layouts found in ACF JSON.', ContentBuilderPackage::TD) . '</p>';
            return;
        }

        $postTypeObjs = get_post_types(['public' => true, 'show_ui' => true], 'objects');

        echo '<div class="z-cb-by-post-type" data-z-cb-by-post-type="1">';

        foreach ($enabledPts as $pt) {
            $label = isset($postTypeObjs[$pt]) ? (string) $postTypeObjs[$pt]->labels->singular_name : $pt;

            $fieldsEnabled  = self::enabledFieldsForPostType($pt);
            $layoutsEnabled = self::enabledLayoutsForPostType($pt);

            echo '<div class="z-cb-group">';
            echo '<div class="z-cb-group__header"><h3 class="z-cb-group__title">' .
                esc_html($label) . ' <code>(' . esc_html($pt) . ')</code>' .
                '</h3></div>';

            // Fields toggles
            foreach (self::ALLOWED_FIELDS as $fieldKey) {
                // allow unchecked submit
                printf(
                    '
                                <input type="hidden" name="%s[cb_fields_by_post_type][%s][%s]" value="0" />',
                    esc_attr(ContentBuilderPackage::OPTION),
                    esc_attr($pt),
                    esc_attr($fieldKey)
                );

                $checked = !empty($fieldsEnabled[$fieldKey]) ? 'checked' : '';
                $id      = 'cb_' . $pt . '_' . $fieldKey;

                $fieldLabel = $fieldKey === 'content__lead'
                    ? esc_html__('Content Lead', ContentBuilderPackage::TD)
                    : $fieldKey;

                printf(
                    '<div class="z-cb-groups">
                        <div class="z-cb-group">
                            <div class="z-cb-group__header"><h3 class="z-cb-group__title">'.esc_html($fieldLabel).'</h3></div>
                            <div class="z-cb-group__list">
                                <div class="z-checkbox__item">
                                    <span>%s</span>
                                    <input type="checkbox" name="%s[cb_fields_by_post_type][%s][%s]" id="%s" value="1" %s />
                                    <label for="%s"></label>
                                </div>
                            </div>
                        </div>
                    </div>',
                    esc_html($fieldLabel),
                    esc_attr(ContentBuilderPackage::OPTION),
                    esc_attr($pt),
                    esc_attr($fieldKey),
                    esc_attr($id),
                    $checked,
                    esc_attr($id)
                );
            }

            echo '<div class="z-cb-enabled-layouts__list">';

            foreach ($choices as $name => $data) {
                $name = (string) $name;

                $layoutKey  = (string) ($data['key'] ?? '');
                $labelRaw   = (string) ($data['label'] ?? $name);
                $labelFinal = $layoutKey !== ''
                    ? AcfTranslations::labelFor($layoutKey, $labelRaw)
                    : __($labelRaw, ContentBuilderPackage::TD);

                $checked = in_array($name, $layoutsEnabled, true) ? 'checked' : '';
                $id      = 'cb_' . $pt . '_layout_' . $name;

                printf(
                    '<div class="z-checkbox__item">
                        <span>%s</span>
                        <input type="checkbox" name="%s[cb_layouts_by_post_type][%s][]" id="%s" value="%s" %s />
                        <label for="%s"></label>
                    </div>',
                    esc_html($labelFinal),
                    esc_attr(ContentBuilderPackage::OPTION),
                    esc_attr($pt),
                    esc_attr($id),
                    esc_attr($name),
                    $checked,
                    esc_attr($id)
                );
            }

            echo '</div>';

            // Allow “no layout selected” submit
            printf(
                '<input type="hidden" name="%s[cb_layouts_by_post_type][%s][]" value="" />',
                esc_attr(ContentBuilderPackage::OPTION),
                esc_attr($pt)
            );

            echo '</div>';
        }

        echo '</div>';
    }

    /** @return array<string,string> */
    private static function availablePostTypeNames(): array
    {
        $names = get_post_types(['public' => true, 'show_ui' => true], 'names');
        unset($names['attachment']);
        return is_array($names) ? $names : [];
    }
}
