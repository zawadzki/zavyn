<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Support;

final class AdminThemeCssVars
{
    /**
     * Convert key/value pairs into a CSS var rule.
     *
     * Example output:
     * :root{--a:1;--b:2;}
     *
     * @param array<string, scalar|null> $vars
     */
    public static function rootCss(array $vars, string $selector = ':root'): string
    {
        $pairs = [];

        foreach ($vars as $k => $v) {
            if (!is_string($k) || $k === '' || !str_starts_with($k, '--')) {
                continue;
            }

            if (!is_scalar($v)) {
                continue;
            }

            $val = is_bool($v) ? ($v ? '1' : '0') : (string) $v;
            if ($val === '') {
                continue;
            }

            $pairs[] = $k . ':' . $val;
        }

        return $pairs ? ($selector . '{' . implode(';', $pairs) . ';}') : '';
    }

    /**
     * Login-specific CSS vars.
     *
     * @param array $opt The module option array (already merged with defaults).
     * @return array<string, string>
     */
    public static function loginVars(array $opt): array
    {
        $logoId  = !empty($opt['login_logo_id']) ? (int) $opt['login_logo_id'] : 0;
        $logoUrl = $logoId ? wp_get_attachment_url($logoId) : '';

        return [
            '--z-login-logo' => $logoUrl
                ? 'url("' . esc_url_raw($logoUrl) . '")'
                : 'none',
        ];
    }
}
