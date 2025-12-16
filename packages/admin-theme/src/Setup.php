<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme;

use Zavyn\Core\Support\Asset;

final class Setup
{
    public static function register(): void
    {
        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminAssets'], 100);
        add_action('login_enqueue_scripts', [self::class, 'enqueueLoginAssets']);

        add_action('wp_enqueue_scripts', [self::class, 'enqueueAdminbarAssets']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueAdminbarAssets'], 5);

        add_action('after_setup_theme', [self::class, 'setupEditorStyles']);

        add_filter('admin_footer_text', [self::class, 'leftAdminFooter']);
        add_filter('update_footer', [self::class, 'rightAdminFooter'], 11);

        add_action('admin_enqueue_scripts', [self::class, 'enqueueMediaModalAssets'], 20);
        add_action('wp_enqueue_scripts', [self::class, 'enqueueMediaModalAssets'], 20);

        add_action('admin_enqueue_scripts', [self::class, 'enqueueClassicEditorUiAssets'], 30);

        add_filter('tiny_mce_before_init', [self::class, 'tinyMceInit']);
        add_action('acf/input/admin_footer', [self::class, 'acfWysiwygCounterScript']);

        add_filter('get_site_icon_url', [self::class, 'faviconFallback'], 10, 3);
    }

    private static function asset(string $relative): string
    {
        return Asset::url(
            ZAVYN_ADMIN_THEME_URL,
            ZAVYN_ADMIN_THEME_DIR,
            $relative,
            (string) ZAVYN_ADMIN_THEME_VERSION
        );
    }

    public static function assetPublic(string $relative): string
    {
        return self::asset($relative);
    }

    private static function enqueueBase(string $context): void
    {
        $handle = "z-admin-base-{$context}";

        wp_enqueue_style(
                $handle,
                self::asset('assets/dist/css/base.css'),
                [],
                ZAVYN_ADMIN_THEME_VERSION
        );
    }

    public static function enqueueAdminAssets(): void
    {
        $ctx = 'admin';
        self::enqueueBase($ctx);

        wp_enqueue_style(
                'z-admin-theme',
                self::asset('assets/dist/css/wp-admin.css'),
                ["z-admin-base-{$ctx}", 'wp-admin'],
                ZAVYN_ADMIN_THEME_VERSION
        );

        if (class_exists('ACF') || function_exists('acf') || function_exists('get_field')) {
            wp_enqueue_style(
                    'z-admin-acf-theme',
                    self::asset('assets/dist/css/acf-theme.css'),
                    ['z-admin-theme'],
                    ZAVYN_ADMIN_THEME_VERSION
            );
        }
    }

    public static function enqueueLoginAssets(): void
    {
        self::enqueueBase('login');

        wp_enqueue_style(
            'z-admin-login',
            self::asset('assets/dist/css/wp-login.css'),
            ['z-admin-base-login'],
            ZAVYN_ADMIN_THEME_VERSION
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
                self::asset('assets/dist/css/wp-admin-bar.css'),
                ["z-admin-base-{$ctx}"],
                ZAVYN_ADMIN_THEME_VERSION
        );
    }

    public static function setupEditorStyles(): void
    {
        add_theme_support('editor-styles');

        add_editor_style([
                self::asset('assets/dist/css/base.css'),
                self::asset('assets/dist/css/wp-tinymce.css'),
        ]);
    }

    public static function tinyMceInit(array $init): array
    {
        $css = [
                self::asset('assets/dist/css/base.css'),
                self::asset('assets/dist/css/wp-tinymce.css'),
        ];

        $to_add = implode(',', $css);

        if (!empty($init['content_css'])) {
            $init['content_css'] .= ',' . $to_add;
        } else {
            $init['content_css'] = $to_add;
        }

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
            self::asset('assets/dist/css/wp-modal.css'),
            ['media-views', "z-admin-base-{$ctx}"],
            ZAVYN_ADMIN_THEME_VERSION
        );
    }

    public static function enqueueClassicEditorUiAssets(): void
    {
        if (!function_exists('get_current_screen')) {
            return;
        }

        $screen = get_current_screen();
        if (!$screen) {
            return;
        }

        if (!in_array($screen->base, ['post', 'post-new'], true)) {
            return;
        }

        if (method_exists($screen, 'is_block_editor') && $screen->is_block_editor()) {
            return;
        }

        $ctx = 'classic-editor';
        self::enqueueBase($ctx);

        $deps = ["z-admin-base-{$ctx}", 'wp-admin'];
        if (wp_style_is('editor-buttons', 'registered')) {
            $deps[] = 'editor-buttons';
        }

        wp_enqueue_style(
            'z-classic-editor-ui',
            self::asset('assets/dist/css/wp-editor.css'),
            $deps,
            ZAVYN_ADMIN_THEME_VERSION
        );
    }

    public static function faviconFallback(string $url, int $size, int $blog_id): string
    {
        return $url ?: (get_template_directory_uri() . '/favicons/favicon.ico');
    }

    public static function leftAdminFooter(): string
    {
        return 'FCG APPS &copy; ' . date('Y');
    }

    public static function rightAdminFooter(): string
    {
        return 'Motyw wersja ' . ZAVYN_ADMIN_THEME_VERSION;
    }

    public static function acfWysiwygCounterScript(): void
    {
        ?>
        <script>
            (function () {
                if (typeof window.acf === "undefined") return;

                window.acf.add_action("wysiwyg_tinymce_init", function (ed, id) {
                    if (!ed || !id) return;

                    const container = document.querySelector(`#wp-${id}-editor-container`);
                    if (!container) return;

                    const status = container.querySelector(".mce-statusbar");
                    if (!status) return;

                    if (status.querySelector(".acfcounter")) return;

                    const counter = document.createElement("div");
                    counter.className = "acfcounter";

                    const wordsEl = document.createElement("span");
                    wordsEl.className = "words";

                    const charsEl = document.createElement("span");
                    charsEl.className = "chars";

                    counter.append(wordsEl, charsEl);
                    status.appendChild(counter);

                    const strip = (html = "") =>
                        html.replace(/<[^>]+>/g, "").replace(/&nbsp;/g, " ").trim();

                    const countWords = (text = "") => {
                        const t = text.trim().replace(/\s+/g, " ");
                        return t ? t.split(" ").length : 0;
                    };

                    const update = () => {
                        const text = strip(ed.getContent({ format: "raw" }) || "");
                        wordsEl.textContent = `Word count: ${countWords(text)}`;
                        charsEl.textContent = `Characters: ${text.replace(/\s+/g, "").length}`;
                    };

                    ed.on("keyup change SetContent undo redo", update);
                    update();
                });
            })();
        </script>
        <?php
    }
}
