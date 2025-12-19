<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Acf;

use Zavyn\ContentBuilder\Package;
use Zavyn\ContentBuilder\Settings\ContentBuilderSettings;
use Zavyn\ContentBuilder\Settings\ContentBuilderSettingsFields;
use Zavyn\Core\Support\Hooks;

final class FieldGroups
{
    private const FLEX_FIELD_NAME = 'content_builder';
    private const GROUP_KEY       = 'group_5ee6ab4ba9c70';
    private const GROUP_JSON      = 'group_5ee6ab4ba9c70.json';

    public static function register(Hooks $hooks): void
    {
        // ACF JSON paths
        $hooks->filter(Package::ID, 'acf/settings/load_json', [self::class, 'addJsonLoadPaths'], 10, 1);
        $hooks->filter(Package::ID, 'acf/settings/save_json', [self::class, 'setJsonSavePath'], 10, 1);

        // Group location + rule matching
        $hooks->filter(Package::ID, 'acf/load_field_group', [self::class, 'applyContentBuilderLocation'], 999, 1);
        $hooks->filter(Package::ID, 'acf/location/rule_match/post_type', [self::class, 'ruleMatchPostType'], 20, 4);

        // Filter layouts shown inside the flexible field
        $hooks->filter(Package::ID, 'acf/load_field/name=' . self::FLEX_FIELD_NAME, [self::class, 'filterFlexibleLayouts'], 10, 1);
    }

    public static function filterFlexibleLayouts(array $field): array
    {
        $postType = self::currentPostTypeForAcf();
        if (!$postType) return $field;

        $enabled = ContentBuilderSettingsFields::getEnabledLayoutsForPostType($postType);

        // empty list => hide all layouts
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
        $screen = function_exists('acf_get_form_data') ? acf_get_form_data('screen') : null;
        if (is_array($screen) && !empty($screen['post_type'])) {
            return (string) $screen['post_type'];
        }

        if (!is_admin()) return null;

        $pt = $_GET['post_type'] ?? '';
        if (is_string($pt) && $pt !== '') return sanitize_key($pt);

        $postId = isset($_GET['post']) ? (int) $_GET['post'] : 0;
        if ($postId > 0) {
            $pt = get_post_type($postId);
            if ($pt) return (string) $pt;
        }

        return null;
    }

    /** @todo Wire into ContentBuilder renderer */
    public static function getEnabledLayouts(): array
    {
        $opt     = get_option(Package::OPTION, []);
        $enabled = is_array($opt) ? ($opt['cb_layouts_by_post_type'] ?? []) : [];

        if (!is_array($enabled) || $enabled === []) return [];

        $enabled = array_values(array_filter($enabled, 'is_string'));
        if ($enabled === []) return [];

        $choices = self::getLayoutChoicesFromJson(); // [name => label]
        if ($choices === []) return [];

        return array_values(array_filter(
            $enabled,
            static fn(string $name): bool => array_key_exists($name, $choices)
        ));
    }

    public static function applyContentBuilderLocation(array $group): array
    {
        if (($group['key'] ?? '') !== self::GROUP_KEY) return $group;

        $enabled = ContentBuilderSettingsFields::getEnabledPostTypes();
        if (empty($enabled)) $enabled = ['news'];

        $group['location'] = array_map(
            static fn(string $pt) => [[
                'param'    => 'post_type',
                'operator' => '==',
                'value'    => $pt,
            ]],
            $enabled
        );

        return $group;
    }

    public static function getLayoutChoicesFromJson(): array
    {
        static $cache = null;
        if (is_array($cache)) return $cache;

        $dir = self::jsonDir();
        if ($dir === '') return $cache = [];

        $jsonFile = rtrim($dir, '/') . '/' . self::GROUP_JSON;
        if (!is_readable($jsonFile)) return $cache = [];

        $raw = file_get_contents($jsonFile);
        if (!is_string($raw) || $raw === '') return $cache = [];

        $group = json_decode($raw, true);
        if (!is_array($group)) return $cache = [];

        $fields = $group['fields'] ?? null;
        if (!is_array($fields)) return $cache = [];

        $flex = self::findFieldRecursive($fields, self::FLEX_FIELD_NAME, 'flexible_content');
        if (!$flex) return $cache = [];

        $choices = [];
        foreach (($flex['layouts'] ?? []) as $layout) {
            if (!is_array($layout)) continue;
            $name  = $layout['name'] ?? null;
            $label = $layout['label'] ?? null;
            if (!is_string($name) || $name === '' || !is_string($label) || $label === '') continue;
            $choices[$name] = $label;
        }

        return $cache = $choices;
    }

    public static function ruleMatchPostType(bool $match, array $rule, array $screen, array $fieldGroup): bool
    {
        if (($fieldGroup['key'] ?? '') !== self::GROUP_KEY) return $match;

        $postType = $screen['post_type'] ?? null;

        if (!$postType && !empty($screen['post']) && is_object($screen['post'])) {
            $postType = get_post_type($screen['post']) ?: null;
        }

        if (!$postType) return $match;

        $enabled = ContentBuilderSettingsFields::getEnabledPostTypes();
        return in_array((string) $postType, $enabled, true);
    }

    private static function findFieldRecursive(array $fields, string $name, string $type): ?array
    {
        foreach ($fields as $f) {
            if (!is_array($f)) continue;

            if (($f['name'] ?? '') === $name && ($f['type'] ?? '') === $type) {
                return $f;
            }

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
        $dir = Package::pluginDir();
        if ($dir === '') return '';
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
