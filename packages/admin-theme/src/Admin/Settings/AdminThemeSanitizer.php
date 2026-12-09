<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Admin\Settings;

use Zavyn\AdminTheme\Package as AdminThemePackage;

final class AdminThemeSanitizer
{
    /** @return array<string,mixed> */
    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Preserve unknown keys
        $existing = get_option(AdminThemePackage::OPTION, []);
        $existing = is_array($existing) ? $existing : [];

        $accent = self::sanitizeHex(
            (string) ($input['accent'] ?? AdminThemePackage::DEFAULTS['accent']),
            (string) AdminThemePackage::DEFAULTS['accent']
        );

        $latte = self::sanitizeHex(
            (string) ($input['latte_accent'] ?? AdminThemePackage::DEFAULTS['latte_accent']),
            (string) AdminThemePackage::DEFAULTS['latte_accent']
        );

        $logo = isset($input['login_logo_id']) ? absint($input['login_logo_id']) : 0;

        $avatar = isset($input['default_avatar_id']) ? absint($input['default_avatar_id']) : 0;
        $force  = !empty($input['default_avatar_force']) ? 1 : 0;

        // Validate that avatar is an image
        if ($avatar > 0) {
            $mime = get_post_mime_type($avatar);
            if (!$mime || !str_starts_with((string) $mime, 'image/')) {
                $avatar = 0;
            }
        }

        $footer = isset($input['default_admin_footer'])
            ? wp_kses_post((string) $input['default_admin_footer'])
            : (string) AdminThemePackage::DEFAULTS['default_admin_footer'];

        $out = [
            'accent'              => $accent,
            'accent_filter'       => isset($input['accent_filter'])
                ? sanitize_text_field((string) $input['accent_filter'])
                : (string) AdminThemePackage::DEFAULTS['accent_filter'],

            'latte_accent'        => $latte,
            'latte_accent_filter' => isset($input['latte_accent_filter'])
                ? sanitize_text_field((string) $input['latte_accent_filter'])
                : (string) AdminThemePackage::DEFAULTS['latte_accent_filter'],

            'login_logo_id'        => $logo,
            'default_avatar_id'    => $avatar,
            'default_avatar_force' => $force,
            'default_admin_footer' => $footer,
            'white_label'          => !empty($input['white_label']) ? 1 : 0,
            'white_label_name'     => mb_substr(sanitize_text_field((string) ($input['white_label_name'] ?? '')), 0, 40),
            'simplified_menu_roles' => self::sanitizeRoles((string) ($input['simplified_menu_roles'] ?? '')),
        ];

        return array_merge($existing, $out);
    }

    /** Role slugs, comma-separated: lower-case keys, no duplicates, at most 20. */
    public static function sanitizeRoles(string $csv): string
    {
        $roles = array_unique(array_filter(array_map(static fn(string $r): string => sanitize_key(trim($r)), explode(',', $csv))));
        return implode(',', array_slice(array_values($roles), 0, 20));
    }

    private static function sanitizeHex(string $hex, string $fallback): string
    {
        $hex = trim($hex);

        if (preg_match('/^#([0-9a-f]{3})$/i', $hex, $m)) {
            $h = strtolower($m[1]);
            return '#' . $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }

        if (preg_match('/^#([0-9a-f]{6})$/i', $hex)) {
            return strtolower($hex);
        }

        return $fallback;
    }
}
