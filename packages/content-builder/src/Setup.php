<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\ContentBuilder\Package;
use Zavyn\Core\Support\I18n;
use Zavyn\ContentBuilder\Cpt\NewsPostType;
use Zavyn\ContentBuilder\Shortcode\ContentBuilderShortcode;
use Zavyn\ContentBuilder\Settings\ContentBuilderSettings;
use Zavyn\ContentBuilder\Support\Assets;

final class Setup
{

    public static function register(): void
    {
        I18n::loadPluginTextdomain(Package::TD, (string) ZAVYN_CONTENT_BUILDER_FILE);

        NewsPostType::register();
        ContentBuilderShortcode::register();
        ContentBuilderSettings::register();

        add_action('admin_enqueue_scripts', [self::class, 'enqueueSettingsHubAssets'], 10);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueEditorAssets'], 20);
    }

    private static function loadTextdomain(): void
    {
        load_plugin_textdomain(
            self::TD,
            false,
            dirname(plugin_basename((string) ZAVYN_CONTENT_BUILDER_FILE)) . '/languages'
        );
    }

    // Assets for Zavyn Settings Hub (tabs/panels page)
    public static function enqueueSettingsHubAssets(string $hook): void
    {
        // Only load on Zavyn settings page
        if ($hook !== 'toplevel_page_zavyn') {
            return;
        }

        if (!\Zavyn\Core\Admin\Screen::isZavynSettingsPage()) {
            return;
        }

        Assets::enqueueScript(
            'zavyn-content-builder-settings',
            'assets/dist/js/content-builder-settings.js'
        );

        wp_localize_script(
            'zavyn-content-builder-settings',
            'ZavynContentBuilderI18n',
            [
                'groups' => [
                    'content' => __('Content', Package::TD),
                    'media'   => __('Media', Package::TD),
                    'ui'      => __('UI', Package::TD),
                    'files'   => __('Files', Package::TD),
                    'other'   => __('Other', Package::TD),
                ],
            ]
        );
    }

    // Assets for post editor
    public static function enqueueEditorAssets(string $hook): void
    {
        if (!current_user_can('edit_posts')) {
            return;
        }

        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }

        $postType = self::currentEditorPostType();
        $fields = $postType ? ContentBuilderSettings::getEnabledFieldsForPostType($postType) : [];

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

    private static function currentEditorPostType(): string
    {
        // ACF/SCF context (optional but nice)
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
            return $pt ? (string) $pt : '';
        }

        return '';
    }
}
