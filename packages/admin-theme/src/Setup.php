<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\AdminTheme\Package as AdminThemePackage;
use Zavyn\AdminTheme\Support\Assets as AdminThemeAssets;
use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Support\Hooks;
use Zavyn\Core\Support\I18n;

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

    public static function register(Hooks $hooks): void
    {
        $hooks->action(AdminThemePackage::ID, 'admin_init', [self::class, 'loadTextdomain'], 0, 0);
        $hooks->action(AdminThemePackage::ID, 'change_locale', [self::class, 'loadTextdomain'], 0, 0);
        $hooks->action(AdminThemePackage::ID, 'login_init', [self::class, 'loadTextdomain'], 0, 0);

        $hooks->action(AdminThemePackage::ID, 'admin_enqueue_scripts', [self::class, 'enqueueAdminAssets'], 100, 0);
        $hooks->action(AdminThemePackage::ID, 'login_enqueue_scripts', [self::class, 'enqueueLoginAssets'], 10, 0);

        $hooks->action(AdminThemePackage::ID, 'wp_enqueue_scripts', [self::class, 'enqueueAdminbarAssets'], 10, 0);
        $hooks->action(AdminThemePackage::ID, 'admin_enqueue_scripts', [self::class, 'enqueueAdminbarAssets'], 5, 0);

        $hooks->action(AdminThemePackage::ID, 'after_setup_theme', [self::class, 'setupEditorStyles'], 10, 0);

        // White-label setting (Pro): core's Branding decides with License::allows('white_label').
        $hooks->filter(AdminThemePackage::ID, 'zavyn/white_label', static fn(bool $on): bool => $on || (int) self::opt()['white_label'] === 1, 10, 1);
        // Simplified menu (Agency): core's Menu decides with License::allows('agency').
        $hooks->filter(AdminThemePackage::ID, 'zavyn/menu/simplified_roles', static fn(array $roles): array => [...$roles, ...array_filter(explode(',', (string) (self::opt()['simplified_menu_roles'] ?? '')))], 10, 1);
        $hooks->filter(AdminThemePackage::ID, 'zavyn/white_label/name', static fn(string $name): string => $name !== '' ? $name : (string) self::opt()['white_label_name'], 10, 1);

        $hooks->filter(AdminThemePackage::ID, 'admin_footer_text', [self::class, 'leftAdminFooter'], 10, 1);
        $hooks->filter(AdminThemePackage::ID, 'update_footer', [self::class, 'rightAdminFooter'], 11, 1);

        $hooks->filter(AdminThemePackage::ID, 'pre_get_avatar_data', [self::class, 'filterDefaultAvatar'], 10, 2);

        $hooks->action(AdminThemePackage::ID, 'admin_enqueue_scripts', [self::class, 'enqueueMediaModalAssets'], 20, 0);
        $hooks->action(AdminThemePackage::ID, 'wp_enqueue_scripts', [self::class, 'enqueueMediaModalAssets'], 20, 0);

        $hooks->action(AdminThemePackage::ID, 'admin_enqueue_scripts', [self::class, 'enqueueZavynStyles'], 30, 1);
        $hooks->action(AdminThemePackage::ID, 'admin_enqueue_scripts', [self::class, 'enqueueClassicEditorUiAssets'], 30, 0);

        $hooks->filter(AdminThemePackage::ID, 'tiny_mce_before_init', [self::class, 'tinyMceInit'], 10, 1);
        $hooks->action(AdminThemePackage::ID, 'admin_enqueue_scripts', [self::class, 'enqueueAcfWysiwygCounter'], 35, 0);

        $hooks->action(AdminThemePackage::ID, 'admin_menu', [self::class, 'adminMenuCleanup'], 999, 0);
    }

    public static function loadTextdomain(): void
    {
        static $loadedLocale = null;

        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        if ($loadedLocale === $locale) {
            return;
        }
        $loadedLocale = $locale;

        $dir = AdminThemePackage::dir();
        if ($dir !== '') {
            I18n::loadMuPluginTextdomain(AdminThemePackage::TD, $dir);
        }
    }

    /**
     * Canonical options read for AdminTheme.
     * Local defaults merge (SettingsRegistry removed).
     *
     * @return array<string,mixed>
     */
    private static function opt(): array
    {
        static $cached = null;
        if (is_array($cached)) {
            return $cached;
        }

        $raw = get_option(AdminThemePackage::OPTION, []);
        $raw = is_array($raw) ? $raw : [];

        $cached = self::mergeDefaults(AdminThemePackage::DEFAULTS, $raw);
        return $cached;
    }

    /** @param array<string,mixed> $defaults @param array<string,mixed> $raw */
    private static function mergeDefaults(array $defaults, array $raw): array
    {
        foreach ($defaults as $k => $v) {
            if (!array_key_exists($k, $raw)) {
                $raw[$k] = $v;
                continue;
            }
            if (is_array($v) && is_array($raw[$k])) {
                $raw[$k] = self::mergeDefaults($v, $raw[$k]);
            }
        }
        return $raw;
    }

    private static function baseHandle(string $context): string
    {
        return "zavyn-admin-base-{$context}";
    }

    private static function enqueueBase(string $context): void
    {
        $handle = self::baseHandle($context);

        if (wp_style_is($handle, 'enqueued')) {
            return;
        }

        AdminThemeAssets::enqueueStyle(
            $handle,
            self::STYLE_BASE,
            []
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

        AdminThemeAssets::enqueueStyle(
            'zavyn-admin-theme',
            self::STYLE_WP_ADMIN,
            [self::baseHandle($ctx), 'wp-admin']
        );

        if (self::hasAcf()) {
            AdminThemeAssets::enqueueStyle(
                'zavyn-admin-acf-theme',
                self::STYLE_ACF_THEME,
                ['zavyn-admin-theme']
            );
        }
    }

    public static function enqueueLoginAssets(): void
    {
        $ctx = 'login';
        self::enqueueBase($ctx);

        AdminThemeAssets::enqueueStyle(
            'zavyn-admin-login',
            self::STYLE_WP_LOGIN,
            [self::baseHandle($ctx)]
        );
    }

    public static function enqueueAdminbarAssets(): void
    {
        if (!is_admin_bar_showing()) {
            return;
        }

        $ctx = is_admin() ? 'adminbar-admin' : 'adminbar-frontend';
        self::enqueueBase($ctx);

        AdminThemeAssets::enqueueStyle(
            'zavyn-admin-bar',
            self::STYLE_WP_ADMIN_BAR,
            [self::baseHandle($ctx)]
        );
    }

    public static function enqueueZavynStyles(string $hook): void
    {
        if (!Screen::isAnyZavynPage()) {
            return;
        }

        $ctx = 'zavyn-theme';
        self::enqueueBase($ctx);

        AdminThemeAssets::enqueueStyle(
            'zavyn-wp-theme',
            self::STYLE_ZAVYN_THEME,
            [self::baseHandle($ctx), 'wp-admin']
        );
    }

    public static function setupEditorStyles(): void
    {
        add_theme_support('editor-styles');

        add_editor_style([
            AdminThemeAssets::url(self::STYLE_BASE),
            AdminThemeAssets::url(self::STYLE_WP_TINYMCE),
        ]);
    }

    public static function tinyMceInit(array $init): array
    {
        $css = [
            AdminThemeAssets::url(self::STYLE_BASE),
            AdminThemeAssets::url(self::STYLE_WP_TINYMCE),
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

        AdminThemeAssets::enqueueStyle(
            'zavyn-wp-modal',
            self::STYLE_WP_MODAL,
            ['media-views', self::baseHandle($ctx)]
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

        AdminThemeAssets::enqueueStyle(
            'zavyn-classic-editor-ui',
            self::STYLE_WP_EDITOR,
            $deps
        );
    }

    /* =======================
     * Misc
     * ======================= */

    public static function adminMenuCleanup(): void
    {
        remove_submenu_page('themes.php', 'site-editor.php');
        remove_submenu_page('themes.php', 'site-editor.php?p=/pattern');
        remove_submenu_page('themes.php', 'site-editor.php?path=/patterns');
        remove_submenu_page('themes.php', 'edit.php?post_type=wp_block');

        remove_action('admin_color_scheme_picker', 'admin_color_scheme_picker');
    }

    public static function leftAdminFooter(?string $text): string
    {
        $opt = get_option(AdminThemePackage::OPTION, []);
        $opt = is_array($opt) ? $opt : [];

        $custom = trim((string) ($opt['default_admin_footer'] ?? ''));
        if ($custom === '' && Branding::whiteLabel()) {
            return (string) $text; // WordPress default instead of the vendor credit
        }
        if ($custom === '') {
            return sprintf(
                '%s &copy; %s',
                esc_html__('FCG APPS', AdminThemePackage::TD),
                esc_html(wp_date('Y'))
            );
        }

        return $custom;
    }

    public static function rightAdminFooter(?string $text): string
    {
        if (Branding::whiteLabel()) {
            return (string) $text; // WordPress version
        }

        return sprintf(
            /* translators: %s: current version of Admin Theme module  */
            esc_html__('Theme version %s', AdminThemePackage::TD),
            esc_html((string) AdminThemePackage::version())
        );
    }

    public static function enqueueAcfWysiwygCounter(): void
    {
        if (!is_admin() || !self::hasAcf() || !function_exists('get_current_screen')) {
            return;
        }

        $screen = get_current_screen();
        if (!$screen || !in_array($screen->base, ['post', 'post-new'], true)) {
            return;
        }

        AdminThemeAssets::enqueueScript(
            'zavyn-admin-acf-wysiwyg-counter',
            'assets/dist/js/acf-wysiwyg-counter.js',
            [],
            true
        );

        wp_add_inline_script(
            'zavyn-admin-acf-wysiwyg-counter',
            'window.ZAVYN_ADMIN_THEME = Object.assign({}, window.ZAVYN_ADMIN_THEME || {}, ' . wp_json_encode([
                'i18n' => [
                    'word_count' => esc_html__('Word count:', AdminThemePackage::TD),
                    'characters' => esc_html__('Characters:', AdminThemePackage::TD),
                ],
            ]) . ');',
            'before'
        );
    }

    /** @param array<string,mixed> $args */
    public static function filterDefaultAvatar(array $args, $id_or_email): array
    {
        if (!get_option('show_avatars')) {
            return $args;
        }

        $opt = self::opt();

        $avatarId = (int) ($opt['default_avatar_id'] ?? 0);
        if ($avatarId <= 0) {
            return $args;
        }

        $force = !empty($opt['default_avatar_force']);
        $found = (bool) ($args['found_avatar'] ?? false);

        if (!$force && $found) {
            return $args;
        }

        $size = isset($args['size']) ? max(1, (int) $args['size']) : 96;

        $src = wp_get_attachment_image_url($avatarId, [$size, $size]) ?: wp_get_attachment_url($avatarId);
        if (!$src) {
            return $args;
        }

        $args['url']          = $src;
        $args['found_avatar'] = true;

        return $args;
    }
}
