<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Support;

use Zavyn\AdminTheme\Settings\AdminThemeSettings;

final class AccentCssVars
{
    private const STYLE_ID = 'zavyn-admin-theme-vars';

    private static bool $printed = false;

    public static function register(): void
    {
        // Early so vars exist for CSS that reads them.
        add_action('admin_head', [self::class, 'printVars'], 1);
        add_action('login_head', [self::class, 'printVars'], 1);
    }

    /**
     * Build the final CSS string (no HTML escaping).
     */
    public static function cssRaw(): string
    {
        $opt = self::option();

        $vars = array_merge(
            self::accentVars($opt),
            AdminThemeCssVars::loginVars($opt)
        );

        // Keep :root as the global scope.
        return AdminThemeCssVars::rootCss($vars, ':root');
    }

    public static function printVars(): void
    {
        if (self::$printed) {
            return;
        }
        self::$printed = true;

        $css = self::cssRaw();
        if ($css === '') {
            return;
        }

        echo "<style id=\"" . esc_attr(self::STYLE_ID) . "\">\n" . $css . "\n</style>\n";
    }

    /**
     * @return array<string, string>
     */
    private static function accentVars(array $opt): array
    {
        $accent       = (string) ($opt['accent'] ?? '#9999d7');
        $accentFilter = self::sanitizeFilter((string) ($opt['accent_filter'] ?? ''));

        $latte        = (string) ($opt['latte_accent'] ?? '#8b8bce');
        $latteFilter  = self::sanitizeFilter((string) ($opt['latte_accent_filter'] ?? ''));

        return [
            '--accent'             => $accent,
            '--accent-filter'      => $accentFilter,
            '--latte-accent'       => $latte,
            '--latte-accent-filter'=> $latteFilter,
        ];
    }

    /**
     * Centralize reading options + defaults.
     */
    private static function option(): array
    {
        $opt = get_option(AdminThemeSettings::OPTION, []);
        $opt = is_array($opt) ? $opt : [];

        // If you applied the AdminThemeSettings refactor, use its DEFAULTS.
        if (defined(AdminThemeSettings::class . '::DEFAULTS')) {
            /** @phpstan-ignore-next-line */
            return wp_parse_args($opt, AdminThemeSettings::DEFAULTS);
        }

        // Fallback (if DEFAULTS isn't present yet).
        return wp_parse_args($opt, [
            'accent'              => '#9999d7',
            'accent_filter'       => 'brightness(0) saturate(100%) invert(69%) sepia(24%) saturate(544%) hue-rotate(202deg) brightness(86%) contrast(96%)',
            'latte_accent'        => '#8b8bce',
            'latte_accent_filter' => 'brightness(0) saturate(100%) invert(68%) sepia(7%) saturate(2242%) hue-rotate(201deg) brightness(83%) contrast(95%)',
            'login_logo_id'       => 0,
        ]);
    }

    private static function sanitizeFilter(string $filter): string
    {
        $filter = trim($filter);
        if ($filter === '') {
            return '';
        }

        // Allow only safe chars for CSS filter functions.
        return preg_replace('/[^a-zA-Z0-9()\s,%.\-]/', '', $filter) ?? '';
    }
}
