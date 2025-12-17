<?php
declare(strict_types=1);

namespace Zavyn\Blocks;

use Zavyn\Blocks\Cpt\NewsPostType;
use Zavyn\Blocks\Shortcode\ContentBuilderShortcode;
use Zavyn\Blocks\Settings\ContentBuilderSettings;
use Zavyn\Blocks\Support\Assets;
use Zavyn\Core\Admin\Screen;

final class Setup
{
    private const TD = 'zavyn-blocks';

    public static function register(): void
    {
        self::loadTextdomain();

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
            dirname(plugin_basename((string) ZAVYN_BLOCKS_FILE)) . '/languages'
        );
    }

    // Assets for Zavyn Settings Hub (tabs/panels page)
    public static function enqueueSettingsHubAssets(string $hook): void
    {
        if (!is_admin() || !current_user_can('administrator')) {
            return;
        }

        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        Assets::enqueueScript(
            'zavyn-blocks-cb-settings',
            'assets/dist/js/content-builder-settings.js'
        );
    }

    // Assets for post editor (Classic + Block editor screens)
    public static function enqueueEditorAssets(string $hook): void
    {
        if (!is_admin() || !current_user_can('edit_posts')) {
            return;
        }

        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }

        $postType = self::currentEditorPostType();
        $fields = $postType ? ContentBuilderSettings::getEnabledFieldsForPostType($postType) : [];

        Assets::enqueueScript(
            'zavyn-blocks-cb-editor',
            'assets/dist/js/content-builder-editor.js',
            ['jquery']
        );

        wp_localize_script('zavyn-blocks-cb-editor', 'ZavynBlocksCB', [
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
