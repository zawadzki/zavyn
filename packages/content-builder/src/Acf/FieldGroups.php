<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Acf;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderOptions;
use Zavyn\Core\Services\License;
use Zavyn\Core\Support\Hooks;

final class FieldGroups
{
    private const FLEX_FIELD_NAME = 'content_builder';
    /** Layout library: Pro add-on layouts, offered in the editor only while License::allows() says so. */
    public const PRO_FEATURE = 'layout_library';
    public const PRO_LAYOUTS = ['content__faq', 'content__pricing', 'content__cta'];
    private const GROUP_KEY       = 'group_5ee6ab4ba9c70';
    private const GROUP_JSON      = 'group_5ee6ab4ba9c70.json';

    public static function register(Hooks $hooks): void
    {
        // ACF JSON paths
        $hooks->filter(ContentBuilderPackage::ID, 'acf/settings/load_json', [self::class, 'addJsonLoadPaths'], 10, 1);
        $hooks->filter(ContentBuilderPackage::ID, 'acf/settings/save_json', [self::class, 'setJsonSavePath'], 10, 1);

        // Group location + rule matching
        $hooks->filter(ContentBuilderPackage::ID, 'acf/load_field_group', [self::class, 'applyContentBuilderLocation'], 999, 1);
        $hooks->filter(ContentBuilderPackage::ID, 'acf/location/rule_match/post_type', [self::class, 'ruleMatchPostType'], 20, 4);

        // Layout library (Pro): not offered for new blocks without the licence
        $hooks->action(ContentBuilderPackage::ID, 'acf/input/admin_head', [self::class, 'hideLockedLayouts'], 10, 0);

        // Filter layouts shown inside the flexible field
        $hooks->filter(
            ContentBuilderPackage::ID,
            'acf/load_field/name=' . self::FLEX_FIELD_NAME,
            [self::class, 'filterFlexibleLayouts'],
            10,
            1
        );
    }

    public static function filterFlexibleLayouts(array $field): array
    {
        if (is_admin() && function_exists('get_current_screen')) {
            $s = get_current_screen();
            if ($s && in_array($s->id, ['acf-field-group', 'edit-acf-field-group'], true)) {
                return $field;
            }
        }

        $postType = self::currentPostTypeForAcf();
        if ($postType === null || $postType === '') {
            return $field;
        }

        // If post type is not enabled at all, hide the field layouts
        if (!ContentBuilderOptions::isEnabledForPostType($postType)) {
            $field['layouts'] = [];
            return $field;
        }

        // Null = not configured yet, show all layouts
        $selection = ContentBuilderOptions::layoutsSelectionForPostType($postType);
        if ($selection === null) {
            return $field;
        }

        // Configured explicitly
        if ($selection === []) {
            $field['layouts'] = [];
            return $field;
        }

        $layouts = $field['layouts'] ?? [];
        $layouts = is_array($layouts) ? $layouts : [];

        $field['layouts'] = array_values(array_filter(
            $layouts,
            static fn($layout): bool =>
                is_array($layout) && in_array((string) ($layout['name'] ?? ''), $selection, true)
        ));

        return $field;
    }

    /** Layout library layouts this site may not add: all of them without the licence, none with it. @return list<string> */
    public static function lockedLayouts(): array
    {
        return License::allows(self::PRO_FEATURE) ? [] : self::PRO_LAYOUTS;
    }

    /**
     * Hides locked layouts in the "Add block" menu of ACF edit screens (acf/input/admin_head). The layout
     * definitions stay: ACF needs them to load, show, save and render blocks saved while the licence was active,
     * so a lapsed licence never removes content. Only the menu links are hidden (a[data-layout]); saved blocks are
     * div.layout[data-layout] and stay visible and editable.
     */
    public static function hideLockedLayouts(): void
    {
        $locked = self::lockedLayouts();
        if ($locked === []) {
            return;
        }
        $selectors = array_map(static fn(string $name): string => 'a[data-layout="' . $name . '"]', $locked);
        echo '<style id="zavyn-layout-library-lock">' . implode(',', $selectors) . '{display:none!important}</style>' . "\n";
    }

    private static function currentPostTypeForAcf(): ?string
    {
        $screen = function_exists('acf_get_form_data') ? acf_get_form_data('screen') : null;
        if (is_array($screen) && !empty($screen['post_type'])) {
            $pt = (string) $screen['post_type'];

            if (in_array($pt, ['acf-field-group', 'acf-field'], true)) {
                return null;
            }

            return $pt;
        }

        if (!is_admin()) {
            return null;
        }

        $pt = $_GET['post_type'] ?? '';
        if (is_string($pt) && $pt !== '') {
            $pt = sanitize_key($pt);

            if (in_array($pt, ['acf-field-group', 'acf-field'], true)) {
                return null;
            }

            return $pt;
        }

        $postId = isset($_GET['post']) ? (int) $_GET['post'] : 0;
        if ($postId > 0) {
            $pt = get_post_type($postId);
            if ($pt) {
                if (in_array((string) $pt, ['acf-field-group', 'acf-field'], true)) {
                    return null;
                }
                return (string) $pt;
            }
        }

        return null;
    }

    public static function applyContentBuilderLocation(array $group): array
    {
        if (($group['key'] ?? '') !== self::GROUP_KEY) {
            return $group;
        }

        $enabled = ContentBuilderOptions::enabledPostTypes();
        if ($enabled === []) {
            $group['location'] = [];
            return $group;
        }

        $group['location'] = array_map(
            static fn(string $pt): array => [[
                'param'    => 'post_type',
                'operator' => '==',
                'value'    => $pt,
            ]],
            $enabled
        );

        return $group;
    }

    /**
     * Returns layout choices from ACF JSON for the Content Builder flexible field
     *
     * @return array<string,array{key:string,label:string}> [layout_name => ['key' => layout_key, 'label' => label]]
     */
    public static function getLayoutChoicesFromJson(): array
    {
        static $cache = null;
        if (is_array($cache)) {
            return $cache;
        }

        $dir = self::jsonDir();
        if ($dir === '') {
            return $cache = [];
        }

        $jsonFile = rtrim($dir, '/') . '/' . self::GROUP_JSON;
        if (!is_readable($jsonFile)) {
            return $cache = [];
        }

        $raw = file_get_contents($jsonFile);
        if (!is_string($raw) || $raw === '') {
            return $cache = [];
        }

        $group = json_decode($raw, true);
        if (!is_array($group)) {
            return $cache = [];
        }

        $fields = $group['fields'] ?? null;
        if (!is_array($fields)) {
            return $cache = [];
        }

        $flex = self::findFieldRecursive($fields, self::FLEX_FIELD_NAME, 'flexible_content');
        if (!$flex) {
            return $cache = [];
        }

        $choices = [];

        foreach (($flex['layouts'] ?? []) as $layout) {
            if (!is_array($layout)) {
                continue;
            }

            $name  = $layout['name'] ?? null;
            $label = $layout['label'] ?? null;
            $key   = $layout['key'] ?? null;

            if (!is_string($name) || $name === '') {
                continue;
            }

            // label is optional fallback to name
            $label = is_string($label) && $label !== '' ? $label : $name;

            // key may be missing in some exports; keep as empty string
            $key = is_string($key) ? $key : '';

            $choices[$name] = [
                'key'   => $key,
                'label' => $label,
            ];
        }

        return $cache = $choices;
    }

    public static function ruleMatchPostType(bool $match, array $rule, array $screen, array $fieldGroup): bool
    {
        if (($fieldGroup['key'] ?? '') !== self::GROUP_KEY) {
            return $match;
        }

        $postType = $screen['post_type'] ?? null;

        if (!$postType && !empty($screen['post']) && is_object($screen['post'])) {
            $postType = get_post_type($screen['post']) ?: null;
        }

        if (!is_string($postType) || $postType === '') {
            return $match;
        }

        return in_array((string) $postType, ContentBuilderOptions::enabledPostTypes(), true);
    }

    private static function findFieldRecursive(array $fields, string $name, string $type): ?array
    {
        foreach ($fields as $f) {
            if (!is_array($f)) {
                continue;
            }

            if (($f['name'] ?? '') === $name && ($f['type'] ?? '') === $type) {
                return $f;
            }

            foreach (['sub_fields', 'fields'] as $childKey) {
                if (!empty($f[$childKey]) && is_array($f[$childKey])) {
                    $found = self::findFieldRecursive($f[$childKey], $name, $type);
                    if ($found) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    private static function jsonDir(): string
    {
        $dir = ContentBuilderPackage::dir();
        if ($dir === '') {
            return '';
        }
        return rtrim($dir, '/') . '/acf-json';
    }

    public static function addJsonLoadPaths(array $paths): array
    {
        $dir = self::jsonDir();
        if ($dir !== '') {
            $paths[] = $dir;
        }
        return $paths;
    }

    public static function setJsonSavePath(string $path): string
    {
        return self::jsonDir() ?: $path;
    }
}
