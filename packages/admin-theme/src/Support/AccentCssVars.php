<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Support;

use Zavyn\AdminTheme\Settings\AccentSettings;

final class AccentCssVars
{
    public static function register(): void
    {
        add_action('admin_head', [self::class, 'printVars'], 1);
        add_action('login_head', [self::class, 'printVars'], 1);
    }

    /**
     * Raw CSS
     */
    public static function cssRaw(): string
    {
        $opt = get_option(AccentSettings::OPTION, []);

        $accent       = self::sanitizeHex((string)($opt['accent'] ?? '#9999d7'));
        $accentFilter = self::sanitizeFilter((string)($opt['accent_filter'] ?? 'brightness(0) saturate(100%) invert(69%) sepia(24%) saturate(544%) hue-rotate(202deg) brightness(86%) contrast(96%)'));

        $latte        = self::sanitizeHex((string)($opt['latte_accent'] ?? '#8b8bce'));
        $latteFilter  = self::sanitizeFilter((string)($opt['latte_accent_filter'] ?? 'brightness(0) saturate(100%) invert(68%) sepia(7%) saturate(2242%) hue-rotate(201deg) brightness(83%) contrast(95%)'));

        return ':root{'
            . '--accent:' . $accent . ';'
            . '--accent-filter:' . $accentFilter . ';'
            . '--latte-accent:' . $latte . ';'
            . '--latte-accent-filter:' . $latteFilter . ';'
            . '}';
    }

    /**
     * HTML-safe CSS for printing inside a <style>
     */
    public static function css(): string
    {
        // escape for HTML context (style tag)
        return esc_html(self::cssRaw());
    }

    public static function printVars(): void
    {
        $css = self::cssRaw();
        // Escape at output time (HTML context)
        echo "<style id=\"zavyn-accent-vars\">\n" . esc_html($css) . "\n</style>\n";
    }

    private static function sanitizeHex(string $hex): string
    {
        $hex = trim($hex);
        if ($hex === '') return '#9999d7';
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex)) {
            return strtolower($hex);
        }

        return '#9999d7';
    }

    private static function sanitizeFilter(string $filter): string
    {
        $filter = trim($filter);
        if ($filter === '') return '';

        return preg_replace('/[^a-zA-Z0-9\(\)\s,%\.\-]/', '', $filter) ?? '';
    }
}
