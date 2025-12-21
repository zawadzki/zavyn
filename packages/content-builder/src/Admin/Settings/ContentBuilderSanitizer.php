<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Admin\Settings;

use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\Package as ContentBuilderPackage;

final class ContentBuilderSanitizer
{
    private const ALLOWED_FIELDS = [
        'content__lead',
    ];

    /** @return array<string,mixed> */
    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Preserve unknown keys + preserve per-post-type config
        $existing = get_option(ContentBuilderPackage::OPTION, []);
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

    /** @return array<string,string> */
    private static function availablePostTypeNames(): array
    {
        $names = get_post_types(['public' => true, 'show_ui' => true], 'names');
        unset($names['attachment']);
        return is_array($names) ? $names : [];
    }
}
