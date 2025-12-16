<?php
declare(strict_types=1);

namespace Zavyn\Blocks\Acf;

final class FieldGroups
{
    private const FLEX_FIELD_NAME = 'content_builder';

    public static function register(): void
    {
        add_filter('acf/load_field_group', [self::class, 'extendGroupLocation']);
        add_filter('acf/load_field/name=' . self::FLEX_FIELD_NAME, [self::class, 'filterFlexibleLayouts']);
    }

    public static function extendGroupLocation(array $group): array
    {
        if (($group['key'] ?? '') !== 'group_5ee6ab4ba9c70') {
            return $group;
        }

        $location = $group['location'] ?? [];
        if (!is_array($location)) {
            $location = [];
        }

        // Already has post_type == news anywhere? then do nothing
        foreach ($location as $andGroup) {
            if (!is_array($andGroup)) continue;

            foreach ($andGroup as $rule) {
                if (!is_array($rule)) continue;

                if (
                    ($rule['param'] ?? null) === 'post_type' &&
                    ($rule['operator'] ?? null) === '==' &&
                    ($rule['value'] ?? null) === 'news'
                ) {
                    $group['location'] = $location;
                    return $group;
                }
            }
        }

        $location[] = [
            [
                'param'    => 'post_type',
                'operator' => '==',
                'value'    => 'news',
            ],
        ];

        $group['location'] = $location;
        return $group;
    }

    public static function filterFlexibleLayouts(array $field): array
    {
        $enabled = self::getEnabledLayouts();

        if (empty($enabled)) {
            return $field;
        }

        $field['layouts'] = array_values(array_filter(
            $field['layouts'] ?? [],
            static fn(array $layout): bool => in_array((string)($layout['name'] ?? ''), $enabled, true)
        ));

        return $field;
    }

    /**
     * Used by renderer too so disabled blocks
     * won't output even if saved earlier
     */
    public static function getEnabledLayouts(): array
    {
        $opt = get_option(\Zavyn\Blocks\Settings\ContentBuilderSettings::OPTION, []);
        $enabled = is_array($opt) ? ($opt['cb_enabled_layouts'] ?? []) : [];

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
        return trailingslashit(ZAVYN_BLOCKS_DIR) . 'acf-json';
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
