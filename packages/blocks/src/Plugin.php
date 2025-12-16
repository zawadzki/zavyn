<?php
declare(strict_types=1);

namespace Zavyn\Blocks;

use Zavyn\Blocks\Cpt\NewsPostType;
use Zavyn\Blocks\Acf\FieldGroups;
use Zavyn\Blocks\Shortcode\ContentBuilderShortcode;
use Zavyn\Blocks\Settings\ContentBuilderSettings;

final class Plugin
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) return;
        self::$booted = true;

        // register ACF JSON filters early
        FieldGroups::register();

        add_action('plugins_loaded', [self::class, 'maybeInit'], 20);
        if (did_action('plugins_loaded') > 0) {
            self::maybeInit();
        }
    }

    private static bool $inited = false;

    public static function maybeInit(): void
    {
        if (self::$inited) return;

        if (self::hasAcfOrScf()) {
            self::$inited = true;
            self::init();

            \Zavyn\Blocks\I18n\AcfTranslations::boot();
            return;
        }

        add_action('acf/init', static function () {
            static $noticeHooked = false;

            if (Plugin::$inited) return;

            if (!Plugin::hasAcfOrScf()) {
                if (!$noticeHooked) {
                    $noticeHooked = true;
                    add_action('admin_notices', [Plugin::class, 'noticeMissingAcf']);
                }
                return;
            }

            Plugin::$inited = true;
            Plugin::init();

            \Zavyn\Blocks\I18n\AcfTranslations::boot();
        }, 20);
    }

    private static function init(): void
    {
        self::loadTextdomain();
        NewsPostType::register();
        ContentBuilderShortcode::register();
        ContentBuilderSettings::register();

        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminAssets']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueEditorAssets'], 20);
    }

    private static function hasAcfOrScf(): bool
    {
        if (function_exists('get_field') || function_exists('acf_add_local_field_group')) {
            return true;
        }

        // Fallback class checks
        return class_exists('ACF') || class_exists('SCF') || class_exists('\SCF\SCF');
    }

    private static function loadTextdomain(): void
    {
        add_action('init', static function () {
            load_plugin_textdomain(
                'zavyn-blocks',
                false,
                dirname(plugin_basename(ZAVYN_BLOCKS_FILE)) . '/languages'
            );
        });
    }

    public static function noticeMissingAcf(): void
    {
        if (!is_admin()) {
            return;
        }

        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('Zavyn Blocks requires Advanced Custom Fields or Secure Custom Fields.', 'zavyn-blocks');
        echo '</p></div>';
    }

    public static function enqueueAdminAssets(string $hook): void
    {
        if (!is_admin()) return;
        if (!current_user_can('administrator')) return;

        $page = $_GET['page'] ?? '';
        if ($page !== \Zavyn\Core\Admin\Menu::PARENT_SLUG) return; // 'zavyn'

        wp_enqueue_style(
            'zavyn-blocks-cb-settings',
            trailingslashit(ZAVYN_BLOCKS_URL) . 'assets/dist/css/content-builder-settings.css',
            [],
            ZAVYN_BLOCKS_VERSION
        );

        wp_enqueue_script(
            'zavyn-blocks-cb-settings',
            trailingslashit(ZAVYN_BLOCKS_URL) . 'assets/dist/js/content-builder-settings.js',
            [],
            ZAVYN_BLOCKS_VERSION,
            true
        );
    }

    public static function enqueueEditorAssets(string $hook): void
    {
        if (!is_admin()) return;

        if (!current_user_can('edit_posts')) return;

        // Only post editor screens
        $allowed = ['post.php', 'post-new.php'];
        if (!in_array($hook, $allowed, true)) return;

        $postType = '';
        if (!empty($_GET['post_type'])) {
            $postType = sanitize_key((string) $_GET['post_type']);
        } elseif (!empty($_GET['post'])) {
            $postType = get_post_type((int) $_GET['post']) ?: '';
        }

        $fields = $postType ? ContentBuilderSettings::getEnabledFieldsForPostType($postType) : [];

        wp_enqueue_script(
            'zavyn-blocks-cb-editor',
            trailingslashit(ZAVYN_BLOCKS_URL) . 'assets/dist/js/content-builder-editor.js',
            ['jquery'],
            ZAVYN_BLOCKS_VERSION,
            true
        );

        wp_localize_script('zavyn-blocks-cb-editor', 'ZavynBlocksCB', [
            'postType'       => $postType,
            'enabledFields'  => $fields,
        ]);
    }

}
