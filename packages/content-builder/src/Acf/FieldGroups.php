<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Acf;

use Zavyn\ContentBuilder\Package;
use Zavyn\ContentBuilder\Settings\ContentBuilderSettings;

final class FieldGroups
{
    private const FLEX_FIELD_NAME = 'content_builder';
    private const GROUP_KEY = 'group_5ee6ab4ba9c70';

    public static function register(): void
    {
        // ACF JSON paths
        add_filter('acf/settings/load_json', [self::class, 'addJsonLoadPaths']);
        add_filter('acf/settings/save_json', [self::class, 'setJsonSavePath']);

        // Group location + rule matching
        add_filter('acf/load_field_group', [self::class, 'applyContentBuilderLocation'], 999);
        add_filter('acf/location/rule_match/post_type', [self::class, 'ruleMatchPostType'], 20, 4);

        // Filter layouts shown inside the flexible field
        add_filter('acf/load_field/name=' . self::FLEX_FIELD_NAME, [self::class, 'filterFlexibleLayouts']);
    }

    public static function filterFlexibleLayouts(array $field): array
    {
        $postType = self::currentPostTypeForAcf();
        if (!$postType) {
            return $field;
        }

        $enabled = ContentBuilderSettings::getEnabledLayoutsForPostType($postType);

        // if empty => hide all layouts
        if (empty($enabled)) {
            $field['layouts'] = [];
            return $field;
        }

        $field['layouts'] = array_values(array_filter(
            $field['layouts'] ?? [],
            static fn(array $layout): bool => in_array((string)($layout['name'] ?? ''), $enabled, true)
        ));

        return $field;
    }

    private static function currentPostTypeForAcf(): ?string
    {
        // common ACF context
        $screen = function_exists('acf_get_form_data') ? acf_get_form_data('screen') : null;
        if (is_array($screen) && !empty($screen['post_type'])) {
            return (string) $screen['post_type'];
        }

        // WP admin context fallback
        if (is_admin()) {
            $pt = $_GET['post_type'] ?? '';
            if (is_string($pt) && $pt !== '') return sanitize_key($pt);

            $postId = isset($_GET['post']) ? (int) $_GET['post'] : 0;
            if ($postId > 0) {
                $pt = get_post_type($postId);
                if ($pt) return (string) $pt;
            }
        }

        return null;
    }

    /**
     * Intended for frontend renderer:
     * prevents rendering disabled layouts
     * even if they exist in saved content.
     *
     * @todo Wire into ContentBuilder renderer
     */
    public static function getEnabledLayouts(): array
    {
        $opt = get_option(Package::OPTION, []);
        $enabled = is_array($opt) ? ($opt['cb_layouts_by_post_type'] ?? []) : [];

        if (!is_array($enabled)) {
            $enabled = [];
        }

        $enabled = array_values(array_filter($enabled, 'is_string'));

        if (empty($enabled)) {
            return [];
        }

        // Keep only layouts that still exist
        $choices = self::getLayoutChoicesFromJson(); // [name => label]
        if (!empty($choices)) {
            $enabled = array_values(array_filter(
                $enabled,
                static fn(string $name): bool => array_key_exists($name, $choices)
            ));
        }

        return $enabled;
    }

    public static function applyContentBuilderLocation(array $group): array
    {
        if (($group['key'] ?? '') !== self::GROUP_KEY) {
            return $group;
        }

        $enabled = ContentBuilderSettings::getEnabledPostTypes();

        // If none selected fallback to news
        if (empty($enabled)) {
            $enabled = ['news'];
        }

        // location = OR groups, each group is AND rules
        $group['location'] = array_map(
            static fn(string $pt) => [[
                'param' => 'post_type',
                'operator' => '==',
                'value' => $pt,
            ]],
            $enabled
        );

        return $group;
    }

    /**
     * Read layouts directly from acf-json
     * group file to avoid SCF recursion.
     */
    public static function getLayoutChoicesFromJson(): array
    {
        static $cache = null;
        if (is_array($cache)) {
            return $cache;
        }

        $jsonFile = self::jsonDir() . '/group_5ee6ab4ba9c70.json';
        if (!is_readable($jsonFile)) {
            $cache = [];
            return $cache;
        }

        $raw = file_get_contents($jsonFile);
        if ($raw === false || $raw === '') {
            $cache = [];
            return $cache;
        }

        $group = json_decode($raw, true);
        if (!is_array($group)) {
            $cache = [];
            return $cache;
        }

        $fields = $group['fields'] ?? [];
        if (!is_array($fields)) {
            $cache = [];
            return $cache;
        }

        $flex = self::findFieldRecursive($fields, self::FLEX_FIELD_NAME, 'flexible_content');
        if (!$flex) {
            $cache = [];
            return $cache;
        }

        $choices = [];
        foreach (($flex['layouts'] ?? []) as $layout) {
            $name  = $layout['name'] ?? null;
            $label = $layout['label'] ?? null;
            if (!$name || !$label) continue;
            $choices[(string)$name] = (string)$label;
        }

        $cache = $choices;
        return $cache;
    }

    public static function ruleMatchPostType(bool $match, array $rule, array $screen, array $fieldGroup): bool
    {
        // Only affect our CB field group
        if (($fieldGroup['key'] ?? '') !== self::GROUP_KEY) {
            return $match;
        }

        // Determine current screen post type
        $postType = $screen['post_type'] ?? null;

        if (!$postType && !empty($screen['post']) && is_object($screen['post'])) {
            $postType = get_post_type($screen['post']) ?: null;
        }

        if (!$postType) {
            return $match;
        }

        $enabled = ContentBuilderSettings::getEnabledPostTypes();

        // Only show the group on enabled post types
        return in_array((string) $postType, $enabled, true);
    }

    /**
     * Recursively search ACF field arrays
     * for a field by name + type
     */
    private static function findFieldRecursive(array $fields, string $name, string $type): ?array
    {
        foreach ($fields as $f) {
            if (!is_array($f)) continue;

            if (($f['name'] ?? '') === $name && ($f['type'] ?? '') === $type) {
                return $f;
            }

            // Common nesting keys
            foreach (['sub_fields', 'fields'] as $childKey) {
                if (!empty($f[$childKey]) && is_array($f[$childKey])) {
                    $found = self::findFieldRecursive($f[$childKey], $name, $type);
                    if ($found) return $found;
                }
            }
        }

        return null;
    }

    private static function jsonDir(): string
    {
        $root = defined('\ZAVYN_CONTENT_BUILDER_DIR')
            ? \ZAVYN_CONTENT_BUILDER_DIR
            : dirname(__DIR__, 3);

        return $root . '/acf-json';
    }

    public static function addJsonLoadPaths(array $paths): array
    {
        $paths[] = self::jsonDir();
        return $paths;
    }

    public static function setJsonSavePath(string $path): string
    {
        return self::jsonDir();
    }
}
