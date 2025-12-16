<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Settings;

use Zavyn\AdminTheme\Setup;

final class AccentSettings
{
    public const OPTION = 'zavyn_admin_theme';
    public const GROUP_SLUG = 'zavyn_admin_theme';
    public const PAGE_SLUG  = 'zavyn_admin_theme';

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueueOnZavynSettings'], 20);
        add_action('zavyn/admin/settings/panels', [self::class, 'renderPanel'], 10);
    }

    public static function registerSettings(): void
    {
        register_setting(
            self::GROUP_SLUG,
            self::OPTION,
            [
                'type' => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
                'default' => [
                    'accent' => '#9999d7',
                    'accent_filter' => 'brightness(0) saturate(100%) invert(69%) sepia(24%) saturate(544%) hue-rotate(202deg) brightness(86%) contrast(96%)',
                    'latte_accent' => '#8b8bce',
                    'latte_accent_filter' => 'brightness(0) saturate(100%) invert(68%) sepia(7%) saturate(2242%) hue-rotate(201deg) brightness(83%) contrast(95%)',
                ],
            ]
        );

        add_settings_section(
            'zavyn_admin_theme_section',
            __('Admin Theme', 'zavyn'),
            static function (): void {
                echo '<p class="description">'
                    . esc_html__('WP Admin changes for styles and other variables. ', 'zavyn-admin-theme')
                    . '</p>';
            },
            self::PAGE_SLUG
        );

        add_settings_field(
            'zavyn_admin_theme_accent',
            __('For dark background', 'zavyn-admin-theme'),
            [self::class, 'renderAccentField'],
            self::PAGE_SLUG,
            'zavyn_admin_theme_section'
        );

        add_settings_field(
            'zavyn_admin_theme_latte_accent',
            __('For light background color', 'zavyn-admin-theme'),
            [self::class, 'renderLatteAccentField'],
            self::PAGE_SLUG,
            'zavyn_admin_theme_section'
        );
    }

    public static function renderPanel(): void
    {
        echo '<section id="zavyn-panel-admin-theme" class="z-settings-panel">';
        echo '<div id="zavyn-settings-sections--admin-theme" class="z-settings-sections">';

        echo '<form method="post" action="options.php">';

        settings_fields(self::GROUP_SLUG);
        do_settings_sections(self::PAGE_SLUG);
        submit_button();

        echo '</form>';

        echo '</div>';
        echo '</section>';
    }

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        $accent = self::sanitizeHex((string)($input['accent'] ?? '#9999d7'));
        $latte  = self::sanitizeHex((string)($input['latte_accent'] ?? '#8b8bce'));

        return [
            'accent' => $accent,
            'accent_filter' => isset($input['accent_filter']) ? sanitize_text_field((string)$input['accent_filter']) : 'brightness(0) saturate(100%) invert(69%) sepia(24%) saturate(544%) hue-rotate(202deg) brightness(86%) contrast(96%)',
            'latte_accent' => $latte,
            'latte_accent_filter' => isset($input['latte_accent_filter']) ? sanitize_text_field((string)$input['latte_accent_filter']) : 'brightness(0) saturate(100%) invert(68%) sepia(7%) saturate(2242%) hue-rotate(201deg) brightness(83%) contrast(95%)',
        ];
    }

    private static function sanitizeHex(string $hex): string
    {
        $hex = trim($hex);

        if (preg_match('/^#([0-9a-f]{3})$/i', $hex, $m)) {
            $h = $m[1];
            return '#' . $h[0].$h[0] . $h[1].$h[1] . $h[2].$h[2];
        }

        if (preg_match('/^#([0-9a-f]{6})$/i', $hex)) {
            return strtolower($hex);
        }

        return '#9999d7';
    }

    public static function renderAccentField(): void
    {
        $opt = get_option(self::OPTION, []);
        $accent = (string)($opt['accent'] ?? '#9999d7');
        $filter = (string)($opt['accent_filter'] ?? 'brightness(0) saturate(100%) invert(69%) sepia(24%) saturate(544%) hue-rotate(202deg) brightness(86%) contrast(96%)');

        printf(
            '<input type="text" class="zavyn-color" data-filter-target="#zavyn-accent-filter" name="%s[accent]" value="%s" />',
            esc_attr(self::OPTION),
            esc_attr($accent)
        );

        printf(
            '<input type="hidden" id="zavyn-accent-filter" name="%s[accent_filter]" value="%s" />',
            esc_attr(self::OPTION),
            esc_attr($filter)
        );

        echo '<p class="description">CSS vars: <code>--accent</code>, <code>--accent-filter</code></p>';
    }

    public static function renderLatteAccentField(): void
    {
        $opt = get_option(self::OPTION, []);
        $accent = (string)($opt['latte_accent'] ?? '#8b8bce');
        $filter = (string)($opt['latte_accent_filter'] ?? 'brightness(0) saturate(100%) invert(68%) sepia(7%) saturate(2242%) hue-rotate(201deg) brightness(83%) contrast(95%)');

        printf(
            '<input type="text" class="zavyn-color" data-filter-target="#zavyn-latte-accent-filter" name="%s[latte_accent]" value="%s" />',
            esc_attr(self::OPTION),
            esc_attr($accent)
        );

        printf(
            '<input type="hidden" id="zavyn-latte-accent-filter" name="%s[latte_accent_filter]" value="%s" />',
            esc_attr(self::OPTION),
            esc_attr($filter)
        );

        echo '<p class="description">CSS vars: <code>--latte-accent</code>, <code>--latte-accent-filter</code></p>';
    }

    public static function enqueueOnZavynSettings(string $hook): void
    {
        $page = isset($_GET['page']) ? (string) $_GET['page'] : '';
        if ($page === '' || !str_starts_with($page, 'zavyn')) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        wp_enqueue_script(
            'zavyn-admin-theme-accent-settings',
            Setup::assetPublic('assets/dist/js/accent-settings.js'),
            ['wp-color-picker', 'jquery'],
            ZAVYN_ADMIN_THEME_VERSION,
            true
        );
    }
}
