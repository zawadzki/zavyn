<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;
use Zavyn\ContentBuilder\Support\Assets as ContentBuilderAssets;
use Zavyn\Core\Support\Hooks;
use Zavyn\Core\Support\I18n;

final class Setup
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(ContentBuilderPackage::ID, 'plugins_loaded', [self::class, 'loadTextdomain'], 20, 0);
        $hooks->action(ContentBuilderPackage::ID, 'change_locale', [self::class, 'loadTextdomain'], 20, 0);
        $hooks->action(ContentBuilderPackage::ID, 'admin_enqueue_scripts', [self::class, 'enqueueEditorAssets'], 20, 1);
        $hooks->action(ContentBuilderPackage::ID, 'wp_enqueue_scripts', [self::class, 'enqueueFrontendAssets'], 20, 0);
    }

    public static function loadTextdomain(): void
    {
        static $loadedLocale = null;

        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        if ($loadedLocale === $locale) {
            return;
        }
        $loadedLocale = $locale;

        $dir = ContentBuilderPackage::dir();
        if ($dir !== '') {
            I18n::loadPackageTextdomain(ContentBuilderPackage::TD, $dir);
        }
    }

    public static function enqueueEditorAssets(string $hook): void
    {
        if (!current_user_can('edit_posts')) {
            return;
        }

        if ($hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }

        $screenPostType = null;
        if (function_exists('get_current_screen')) {
            $s = get_current_screen();
            $screenPostType = $s ? (string) ($s->post_type ?? '') : null;
        }

        if ($screenPostType === 'acf-field-group') {
            return;
        }

        $postType = self::currentEditorPostType();
        if ($postType === 'acf-field-group' || $postType === 'acf-field') {
            return;
        }

        $fields = $postType ? self::enabledFieldsForPostType($postType) : [];

        ContentBuilderAssets::enqueueScript(
            'zavyn-content-builder-cb-editor',
            'assets/dist/js/content-builder-editor.js',
            ['jquery']
        );

        wp_localize_script('zavyn-content-builder-cb-editor', 'ZavynContentBuilder', [
            'postType'      => $postType,
            'enabledFields' => $fields,
        ]);
    }

    public static function enqueueFrontendAssets(): void
    {
        $scriptPath = ContentBuilderPackage::dir() . '/assets/dist/js/content-builder-ui.js';
        if (!is_file($scriptPath)) {
            return;
        }

        ContentBuilderAssets::enqueueScript(
            'zavyn-content-builder-ui',
            'assets/dist/js/content-builder-ui.js',
            [],
            true
        );

        $stylePath = ContentBuilderPackage::dir() . '/assets/dist/js/content-builder-ui.css';
        if (is_file($stylePath)) {
            ContentBuilderAssets::enqueueStyle(
                'zavyn-content-builder-ui',
                'assets/dist/js/content-builder-ui.css'
            );
        }
    }

    private static function currentEditorPostType(): ?string
    {
        if (function_exists('acf_get_form_data')) {
            $pt = acf_get_form_data('post_type');
            if (is_string($pt) && $pt !== '') {
                return sanitize_key($pt);
            }
        }

        if (!empty($_GET['post_type'])) {
            return sanitize_key((string) $_GET['post_type']);
        }

        if (!empty($_GET['post'])) {
            $pt = get_post_type((int) $_GET['post']);
            return $pt ? (string) $pt : null;
        }

        return null;
    }

    /**
     * Read enabled field toggles for a post type from the option.
     *
     * @return array<string,int>
     */
    private static function enabledFieldsForPostType(string $postType): array
    {
        $postType = sanitize_key($postType);

        $opt = get_option(ContentBuilderPackage::OPTION, []);
        $opt = is_array($opt) ? $opt : [];

        $map = $opt['cb_fields_by_post_type'] ?? [];
        $map = is_array($map) ? $map : [];

        $fields = $map[$postType] ?? [];
        $fields = is_array($fields) ? $fields : [];

        return [
            'content__lead' => !empty($fields['content__lead']) ? 1 : 0,
        ];
    }
}
