<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderOptions;
use Zavyn\Core\Support\Hooks;
use Zavyn\Core\Support\I18n;
use Zavyn\ContentBuilder\Support\Assets;

final class Setup
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(Package::ID, 'init', [self::class, 'loadTextdomain'], 1, 0);

        $hooks->action(Package::ID, 'admin_enqueue_scripts', [self::class, 'enqueueEditorAssets'], 20, 1);
    }

    public static function loadTextdomain(): void
    {
        $file = Package::pluginFile();
        if ($file !== '') {
            I18n::loadPluginTextdomain(Package::TD, $file);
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

        $postType = self::currentEditorPostType();
        $fields = $postType ? ContentBuilderOptions::enabledFieldsForPostType($postType) : [];

        Assets::enqueueScript(
            'zavyn-content-builder-cb-editor',
            'assets/dist/js/content-builder-editor.js',
            ['jquery']
        );

        wp_localize_script('zavyn-content-builder-cb-editor', 'ZavynContentBuilder', [
            'postType'      => $postType,
            'enabledFields' => $fields,
        ]);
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
     * Read enabled field toggles for a post type from the option,
     * without depending on ContentBuilderSettingsFields.
     *
     * @return array<string,int>
     */
    private static function enabledFieldsForPostType(string $postType): array
    {
        $postType = sanitize_key($postType);

        $opt = get_option(Package::OPTION, []);
        $opt = is_array($opt) ? $opt : [];

        $map = $opt['cb_fields_by_post_type'] ?? [];
        $map = is_array($map) ? $map : [];

        $fields = $map[$postType] ?? [];
        $fields = is_array($fields) ? $fields : [];

        // Keep stable keys for JS
        return [
            'content__lead' => !empty($fields['content__lead']) ? 1 : 0,
        ];
    }
}
