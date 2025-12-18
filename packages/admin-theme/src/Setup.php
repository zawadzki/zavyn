<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Support\I18n;
use Zavyn\AdminTheme\Support\Assets;

final class Setup
{
    private const STYLE_BASE         = 'assets/dist/css/base.css';
    private const STYLE_WP_ADMIN     = 'assets/dist/css/wp-admin.css';
    private const STYLE_WP_LOGIN     = 'assets/dist/css/wp-login.css';
    private const STYLE_WP_ADMIN_BAR = 'assets/dist/css/wp-admin-bar.css';
    private const STYLE_WP_TINYMCE   = 'assets/dist/css/wp-tinymce.css';
    private const STYLE_WP_MODAL     = 'assets/dist/css/wp-modal.css';
    private const STYLE_WP_EDITOR    = 'assets/dist/css/wp-editor.css';
    private const STYLE_ACF_THEME    = 'assets/dist/css/acf-theme.css';
    private const STYLE_ZAVYN_THEME  = 'assets/dist/css/wp-zavyn.css';

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'loadTextdomain'], 0);
        add_action('login_init', [self::class, 'loadTextdomain'], 0);
        add_action('change_locale', [self::class, 'loadTextdomain'], 0);

        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminAssets'], 100);
        add_action('login_enqueue_scripts', [self::class, 'enqueueLoginAssets']);

        add_action('wp_enqueue_scripts', [self::class, 'enqueueAdminbarAssets']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminbarAssets'], 5);

        add_action('after_setup_theme', [self::class, 'setupEditorStyles']);

        add_filter('admin_footer_text', [self::class, 'leftAdminFooter'], 10);
        add_filter('update_footer', [self::class, 'rightAdminFooter'], 11);

        add_action('admin_enqueue_scripts', [self::class, 'enqueueMediaModalAssets'], 20);
        add_action('wp_enqueue_scripts', [self::class, 'enqueueMediaModalAssets'], 20);

        add_action('admin_enqueue_scripts', [self::class, 'enqueueZavynStyles'], 30);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueClassicEditorUiAssets'], 30);

        add_filter('tiny_mce_before_init', [self::class, 'tinyMceInit']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueAcfWysiwygCounter'], 35);

        add_action('admin_menu', [self::class, 'adminMenuCleanup']);
    }

    public static function loadTextdomain(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;

        I18n::loadMuPluginTextdomain(Package::TD, (string) ZAVYN_ADMIN_THEME_DIR);
    }

    private static function baseHandle(string $context): string
    {
        return "z-admin-base-{$context}";
    }

    private static function enqueueBase(string $context): void
    {
        $handle = self::baseHandle($context);

        if (wp_style_is($handle, 'enqueued')) {
            return;
        }

        wp_enqueue_style(
            $handle,
            Assets::url(self::STYLE_BASE),
            [],
            null
        );
    }

    private static function hasAcf(): bool
    {
        return class_exists('ACF') || function_exists('acf') || function_exists('get_field');
    }

    /* =======================
     * Enqueues
     * ======================= */

    public static function enqueueAdminAssets(): void
    {
        $ctx = 'admin';
        self::enqueueBase($ctx);

        wp_enqueue_style(
            'z-admin-theme',
            Assets::url(self::STYLE_WP_ADMIN),
            [self::baseHandle($ctx), 'wp-admin'],
            null
        );

        if (self::hasAcf()) {
            wp_enqueue_style(
                'z-admin-acf-theme',
                Assets::url(self::STYLE_ACF_THEME),
                ['z-admin-theme'],
                null
            );
        }
    }

    public static function enqueueLoginAssets(): void
    {
        $ctx = 'login';
        self::enqueueBase($ctx);

        wp_enqueue_style(
            'z-admin-login',
            Assets::url(self::STYLE_WP_LOGIN),
            [self::baseHandle($ctx)],
            null
        );
    }

    public static function enqueueAdminbarAssets(): void
    {
        if (!is_admin_bar_showing()) {
            return;
        }

        $ctx = is_admin() ? 'adminbar-admin' : 'adminbar-frontend';
        self::enqueueBase($ctx);

        wp_enqueue_style(
            'z-admin-bar',
            Assets::url(self::STYLE_WP_ADMIN_BAR),
            [self::baseHandle($ctx)],
            null
        );
    }

    public static function enqueueZavynStyles(string $hook): void
    {
        // Only load on Zavyn settings page
        if ($hook !== 'toplevel_page_zavyn') {
            return;
        }

        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        $ctx = 'zavyn-theme';
        self::enqueueBase($ctx);

        wp_enqueue_style(
            'z-wp-theme',
            Assets::url(self::STYLE_ZAVYN_THEME),
            [self::baseHandle($ctx), 'wp-admin'],
            null
        );
    }

    public static function setupEditorStyles(): void
    {
        add_theme_support('editor-styles');

        add_editor_style([
            Assets::url(self::STYLE_BASE),
            Assets::url(self::STYLE_WP_TINYMCE),
        ]);
    }

    public static function tinyMceInit(array $init): array
    {
        $css = [
            Assets::url(self::STYLE_BASE),
            Assets::url(self::STYLE_WP_TINYMCE),
        ];

        $toAdd = implode(',', $css);

        $init['content_css'] = empty($init['content_css'])
            ? $toAdd
            : $init['content_css'] . ',' . $toAdd;

        return $init;
    }

    public static function enqueueMediaModalAssets(): void
    {
        if (!is_admin() && !is_admin_bar_showing()) {
            return;
        }

        wp_enqueue_media();

        $ctx = is_admin() ? 'modal-admin' : 'modal-frontend';
        self::enqueueBase($ctx);

        wp_enqueue_style(
            'z-wp-modal',
            Assets::url(self::STYLE_WP_MODAL),
            ['media-views', self::baseHandle($ctx)],
            null
        );
    }

    public static function enqueueClassicEditorUiAssets(): void
    {
        if (!function_exists('get_current_screen')) {
            return;
        }

        $screen = get_current_screen();
        if (
            !$screen ||
            !in_array($screen->base, ['post', 'post-new'], true) ||
            (method_exists($screen, 'is_block_editor') && $screen->is_block_editor())
        ) {
            return;
        }

        $ctx = 'classic-editor';
        self::enqueueBase($ctx);

        $deps = [self::baseHandle($ctx), 'wp-admin'];
        if (wp_style_is('editor-buttons', 'registered')) {
            $deps[] = 'editor-buttons';
        }

        wp_enqueue_style(
            'z-classic-editor-ui',
            Assets::url(self::STYLE_WP_EDITOR),
            $deps,
            null
        );
    }

    /* =======================
     * Misc
     * ======================= */

    public static function adminMenuCleanup(): void
    {
        remove_submenu_page('themes.php', 'site-editor.php?p=/pattern');
        remove_submenu_page('themes.php', 'site-editor.php?path=/patterns');
        remove_submenu_page('themes.php', 'edit.php?post_type=wp_block');

        remove_action('admin_color_scheme_picker', 'admin_color_scheme_picker');
    }

    public static function leftAdminFooter(?string $text): string
    {
        return sprintf(
            '%s &copy; %s',
            esc_html__('FCG APPS', Package::TD),
            esc_html(wp_date('Y'))
        );
    }

    public static function rightAdminFooter(?string $text): string
    {
        return sprintf(
            esc_html__('Theme version %s', Package::TD),
            esc_html((string) ZAVYN_ADMIN_THEME_VERSION)
        );
    }

    public static function enqueueAcfWysiwygCounter(): void
    {
        if (
            !is_admin() ||
            !self::hasAcf() ||
            !function_exists('get_current_screen')
        ) {
            return;
        }

        $screen = get_current_screen();
        if (!$screen || !in_array($screen->base, ['post', 'post-new'], true)) {
            return;
        }

        wp_enqueue_script(
            'z-admin-acf-wysiwyg-counter',
            Assets::url('assets/dist/js/acf-wysiwyg-counter.js'),
            [],
            null,
            true
        );

        wp_add_inline_script(
            'z-admin-acf-wysiwyg-counter',
            'window.ZAVYN_ADMIN_THEME = Object.assign({}, window.ZAVYN_ADMIN_THEME || {}, ' . wp_json_encode([
                'i18n' => [
                    'word_count' => esc_html__('Word count:', Package::TD),
                    'characters' => esc_html__('Characters:', Package::TD),
                ],
            ]) . ');',
            'before'
        );
    }
}
