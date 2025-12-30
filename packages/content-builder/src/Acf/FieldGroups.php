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

        // Group location + rule matching
        $hooks->filter(ContentBuilderPackage::ID, 'acf/location/rule_match/post_type', [self::class, 'ruleMatchPostType'], 20, 4);

        // Filter layouts shown inside the flexible field
        $hooks->filter(
            ContentBuilderPackage::ID,
            'acf/load_field/name=' . self::FLEX_FIELD_NAME,
            [self::class, 'filterFlexibleLayouts'],
            10,
            1
        );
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
