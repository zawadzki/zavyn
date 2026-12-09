<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Acf;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderOptions;
use Zavyn\Core\Support\Hooks;

final class FieldGroups
{
    private const FLEX_FIELD_NAME = 'content_builder';
    private const GROUP_KEY       = 'group_5ee6ab4ba9c70';
    private const GROUP_JSON      = 'group_5ee6ab4ba9c70.json';

    public static function register(Hooks $hooks): void
    {
        // ACF JSON paths
        $hooks->filter(ContentBuilderPackage::ID, 'acf/settings/load_json', [self::class, 'addJsonLoadPaths'], 10, 1);
        $hooks->filter(ContentBuilderPackage::ID, 'acf/settings/save_json', [self::class, 'setJsonSavePath'], 10, 1);
        $hooks->filter(ContentBuilderPackage::ID, 'acf/json/save_file', [self::class, 'filterJsonSaveFile'], 10, 2);
        $hooks->action(ContentBuilderPackage::ID, 'acf/init', [self::class, 'reregisterFieldGroupsDeterministic'], 99, 0);
        $hooks->filter(ContentBuilderPackage::ID, 'acf/load_field/type=clone', [self::class, 'normalizeCloneFieldForScf'], 9998, 1);
        $hooks->filter(ContentBuilderPackage::ID, 'acf/update_value/type=flexible_content', [self::class, 'wrapFlatRowsInClone'], 5, 3);

        // Group location + rule matching
        $hooks->filter(ContentBuilderPackage::ID, 'acf/load_field_group', [self::class, 'applyContentBuilderLocation'], 999, 1);
        $hooks->filter(ContentBuilderPackage::ID, 'acf/location/rule_match/post_type', [self::class, 'ruleMatchPostType'], 20, 4);

        // Layouts unticked for the post type: not offered for new blocks. The field
        // definition always keeps every layout: ACF needs it to load, show, save and render stored blocks.
        $hooks->action(ContentBuilderPackage::ID, 'acf/input/admin_head', [self::class, 'hideUntickedLayouts'], 10, 0);
    }

    /**
     * update_field() with the field names of a layout (imports, the demo, themes) saves nothing for a layout whose clone
     * SCF keeps as a clone field instead of expanding it seamlessly (it does so for some layouts, see
     * Normalizer::flattenScfCloneWrappers). For those layouts the row is wrapped in the clone field name; expanded
     * layouts and rows posted by the editor (field keys) are left alone. Stored meta keys are the same either way.
     */
    public static function wrapFlatRowsInClone(mixed $value, mixed $postId = null, array $field = []): mixed
    {
        if (($field['name'] ?? '') !== self::FLEX_FIELD_NAME || !is_array($value)) {
            return $value;
        }
        $clones = []; // layout name => clone field name, only where the layout still holds an unexpanded clone
        foreach ((array) ($field['layouts'] ?? []) as $layout) {
            foreach ((array) ($layout['sub_fields'] ?? []) as $sub) {
                if (($sub['type'] ?? '') === 'clone' && str_starts_with((string) ($sub['name'] ?? ''), 'cb_clone__')) {
                    $clones[(string) ($layout['name'] ?? '')] = (string) $sub['name'];
                }
            }
        }
        foreach ($value as $i => $row) {
            $clone = is_array($row) ? ($clones[(string) ($row['acf_fc_layout'] ?? '')] ?? '') : '';
            if ($clone === '' || isset($row[$clone])) {
                continue;
            }
            $rest = array_diff_key($row, ['acf_fc_layout' => 1]);
            if ($rest === [] || array_filter(array_keys($rest), static fn($k): bool => str_starts_with((string) $k, 'field_')) !== []) {
                continue;
            }
            $value[$i] = ['acf_fc_layout' => $row['acf_fc_layout'], $clone => $rest];
        }
        return $value;
    }

    public static function normalizeCloneFieldForScf(array $field): array
    {
        // Only touch clones
        $key = (string) ($field['key'] ?? '');
        if (!str_starts_with($key, 'field_cb_clone_')) {
            return $field;
        }

        if (!isset($field['layout']) || !is_string($field['layout']) || $field['layout'] === '') {
            $field['layout'] = 'block';
        }

        $field['display'] = 'seamless';
        $field['prefix_name'] = 0;
        $field['prefix_label'] = 0;

        return $field;
    }

    /**
     * Layouts the settings do not offer for new blocks on $postType: all of them when the post type is disabled or
     * configured to none, none while not configured yet, otherwise the ones not ticked. @return list<string>
     */
    public static function untickedLayouts(string $postType): array
    {
        $all = array_keys(self::getLayoutChoicesFromJson());
        if (!ContentBuilderOptions::isEnabledForPostType($postType)) {
            return $all;
        }
        $selection = ContentBuilderOptions::layoutsSelectionForPostType($postType);
        return $selection === null ? [] : array_values(array_diff($all, $selection));
    }

    /** Hides unticked layouts in the "Add block" menu only (a[data-layout]); saved blocks (div.layout) stay. */
    public static function hideUntickedLayouts(): void
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $postType = is_object($screen) ? (string) ($screen->post_type ?? '') : '';
        $hidden = $postType === '' ? [] : self::untickedLayouts($postType);
        if ($hidden === []) {
            return;
        }
        $selectors = array_map(static fn(string $name): string => 'a[data-layout="' . $name . '"]', $hidden);
        echo '<style id="zavyn-layout-unticked">' . implode(',', $selectors) . '{display:none!important}</style>' . "\n";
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

        $dir = self::jsonShellDir();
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

        // First respect ACF's own evaluation of the rule
        // if it doesn't match, never override that
        if (!$match) {
            return false;
        }

        // Only allow if this post type is enabled in options
        $postType = $screen['post_type'] ?? null;

        if (!$postType && !empty($screen['post']) && is_object($screen['post'])) {
            $postType = get_post_type($screen['post']) ?: null;
        }

        if (!is_string($postType) || $postType === '') {
            return false;
        }

        return in_array($postType, ContentBuilderOptions::enabledPostTypes(), true);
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

    private static function jsonBaseDir(): string
    {
        $dir = ContentBuilderPackage::dir();
        if ($dir === '') {
            return '';
        }
        return rtrim($dir, '/') . '/acf-json';
    }

    private static function jsonLayoutsDir(): string
    {
        $dir = self::jsonBaseDir();
        if ($dir === '') {
            return '';
        }

        return rtrim($dir, '/') . '/layouts';
    }

    private static function jsonShellDir(): string
    {
        $dir = self::jsonBaseDir();
        if ($dir === '') {
            return '';
        }

        return rtrim($dir, '/') . '/shell';
    }

    public static function addJsonLoadPaths(array $paths): array
    {
        $layoutsDir = self::jsonLayoutsDir();
        $shellDir   = self::jsonShellDir();

        $paths = array_values(array_filter(
            $paths,
            static fn(string $path): bool => $path !== $layoutsDir && $path !== $shellDir
        ));

        $prepend = array_values(array_filter([$layoutsDir, $shellDir]));
        return array_merge($prepend, $paths);
    }

    public static function setJsonSavePath(string $path): string
    {
        self::ensureJsonDirsExist();
        return self::jsonBaseDir() ?: $path;
    }

    public static function filterJsonSaveFile(string $path, ?array $group = null): string
    {
        self::ensureJsonDirsExist();
        if (!is_array($group)) {
            return $path;
        }

        $fileName = basename($path);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return $path;
        }

        if (self::isShellGroup($group)) {
            $dir = self::jsonShellDir();
            if ($dir !== '') {
                return rtrim($dir, '/') . '/' . $fileName;
            }
        }

        if (self::isLayoutGroup($group)) {
            $dir = self::jsonLayoutsDir();
            if ($dir !== '') {
                return rtrim($dir, '/') . '/' . $fileName;
            }
        }

        return $path;
    }

    private static function isShellGroup(array $group): bool
    {
        return ($group['key'] ?? '') === self::GROUP_KEY;
    }

    private static function isLayoutGroup(array $group): bool
    {
        $key = $group['key'] ?? '';
        if (is_string($key) && str_starts_with($key, 'group_cb_layout_')) {
            return true;
        }

        $title = $group['title'] ?? '';
        return is_string($title) && str_starts_with($title, 'CB / Layout /');
    }

    public static function reregisterFieldGroupsDeterministic(): void
    {
        static $done = false;
        if ($done || !is_admin()) {
            return;
        }

        if (!function_exists('acf_add_local_field_group')) {
            return;
        }

        $layoutsDir = self::jsonLayoutsDir();
        $shellDir   = self::jsonShellDir();

        if (
            $layoutsDir === '' ||
            $shellDir === '' ||
            !is_dir($layoutsDir) ||
            !is_readable($layoutsDir) ||
            !is_dir($shellDir) ||
            !is_readable($shellDir)
        ) {
            return;
        }

        $layoutFiles = glob(rtrim($layoutsDir, '/') . '/*.json') ?: [];
        sort($layoutFiles, SORT_STRING);

        foreach ($layoutFiles as $file) {
            if (!is_readable($file)) {
                continue;
            }

            $raw = file_get_contents($file);
            if (!is_string($raw) || $raw === '') {
                continue;
            }

            $group = json_decode($raw, true);
            if (!is_array($group)) {
                continue;
            }

            $key = $group['key'] ?? '';
            if (!is_string($key) || $key === '' || !str_starts_with($key, 'group_')) {
                continue;
            }

            $fields = $group['fields'] ?? null;
            if (!is_array($fields)) {
                continue;
            }

            acf_add_local_field_group($group);
        }

        $shellFile = rtrim($shellDir, '/') . '/' . self::GROUP_JSON;
        if (is_readable($shellFile)) {
            $raw = file_get_contents($shellFile);
            if (is_string($raw) && $raw !== '') {
                $group = json_decode($raw, true);
                if (is_array($group) && ($group['key'] ?? '') === self::GROUP_KEY) {
                    acf_add_local_field_group($group);
                }
            }
        }

        $done = true;
    }

    private static function ensureJsonDirsExist(): void
    {
        $dirs = [
            self::jsonBaseDir(),
            self::jsonLayoutsDir(),
            self::jsonShellDir(),
        ];

        foreach ($dirs as $dir) {
            if ($dir === '' || is_dir($dir)) {
                continue;
            }

            if (function_exists('wp_mkdir_p')) {
                wp_mkdir_p($dir);
                continue;
            }

            @mkdir($dir, 0775, true);
        }
    }
}
