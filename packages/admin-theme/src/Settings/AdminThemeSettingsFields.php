<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Settings;

use Zavyn\AdminTheme\Package;
use Zavyn\Core\Admin\Settings\SettingsRegistry;

final class AdminThemeSettingsFields
{
    /** @return array<string,mixed> */
    private static function option(): array
    {
        return SettingsRegistry::all(Package::KEY);
    }

    public static function renderLoginLogoField(): void
    {
        $opt = self::option();
        $id  = (int) ($opt['login_logo_id'] ?? 0);
        $url = $id ? wp_get_attachment_url($id) : '';
        ?>
        <div class="z-media-field"
             data-target="login_logo_id"
             data-title="<?php echo esc_attr__('Select login logo', Package::TD); ?>"
             data-button="<?php echo esc_attr__('Use this logo', Package::TD); ?>"
        >
            <input
                type="hidden"
                id="login_logo_id"
                name="<?php echo esc_attr(Package::OPTION); ?>[login_logo_id]"
                value="<?php echo esc_attr((string) $id); ?>"
            />

            <div>
                <div class="z-media-preview"><?php
                    if ($url) {
                        echo '<img src="' . esc_url($url) . '" alt="" />';
                    }
                    ?></div>

                <button type="button" class="button z-media-pick">
                    <?php echo esc_html__('Upload logo', Package::TD); ?>
                </button>

                <button type="button" class="button-link delete-attachment z-media-remove" <?php disabled(!$id); ?>>
                    <?php echo esc_html__('Remove', Package::TD); ?>
                </button>
            </div>

            <p class="description">
                <?php echo esc_html__('Logo that appears during login screen.', Package::TD); ?>
            </p>
        </div>
        <?php
    }

    public static function renderDefaultAvatarField(): void
    {
        $opt   = self::option();
        $id    = (int) ($opt['default_avatar_id'] ?? 0);
        $force = !empty($opt['default_avatar_force']);

        $url = $id ? (wp_get_attachment_image_url($id, [96, 96]) ?: wp_get_attachment_url($id)) : '';
        ?>
        <div
            class="z-media-field"
            data-target="default_avatar_id"
            data-title="<?php echo esc_attr__('Select default avatar', Package::TD); ?>"
            data-button="<?php echo esc_attr__('Use this avatar', Package::TD); ?>"
        >
            <input
                type="hidden"
                id="default_avatar_id"
                name="<?php echo esc_attr(Package::OPTION); ?>[default_avatar_id]"
                value="<?php echo esc_attr((string) $id); ?>"
            />

            <div>
                <div class="z-media-preview"><?php
                    if ($url) {
                        echo '<img src="' . esc_url($url) . '" alt=""/>';
                    }
                    ?></div>

                <button type="button" class="button z-media-pick">
                    <?php echo esc_html__('Choose avatar', Package::TD); ?>
                </button>

                <button type="button" class="button-link delete-attachment z-media-remove" <?php disabled(!$id); ?>>
                    <?php echo esc_html__('Remove', Package::TD); ?>
                </button>

                <div class="z-checkbox__item z-checkbox__item--sm">
                    <span><?php echo esc_html__('Enabled', Package::TD); ?></span>
                    <input
                        type="checkbox"
                        id="default_avatar_force"
                        name="<?php echo esc_attr(Package::OPTION); ?>[default_avatar_force]"
                        value="1"
                        <?php checked($force); ?>
                    />
                    <label for="default_avatar_force"></label>
                </div>
            </div>

            <p class="description">
                <?php echo esc_html__('Used when a user has no avatar (or forced for all users if enabled).', Package::TD); ?>
            </p>
        </div>
        <?php
    }

    public static function renderAccentField(): void
    {
        $opt    = self::option();
        $accent = (string) ($opt['accent'] ?? Package::DEFAULTS['accent']);
        $filter = (string) ($opt['accent_filter'] ?? Package::DEFAULTS['accent_filter']);

        printf(
            '<input type="text" class="zavyn-color" data-filter-target="#zavyn-accent-filter" name="%s[accent]" value="%s" />',
            esc_attr(Package::OPTION),
            esc_attr($accent)
        );

        printf(
            '<input type="hidden" id="zavyn-accent-filter" name="%s[accent_filter]" value="%s" />',
            esc_attr(Package::OPTION),
            esc_attr($filter)
        );

        echo '<p class="description">' .
            esc_html__('CSS vars:', Package::TD) .
            ' <code>--accent</code>, <code>--accent-filter</code></p>';
    }

    public static function renderLatteAccentField(): void
    {
        $opt    = self::option();
        $accent = (string) ($opt['latte_accent'] ?? Package::DEFAULTS['latte_accent']);
        $filter = (string) ($opt['latte_accent_filter'] ?? Package::DEFAULTS['latte_accent_filter']);

        printf(
            '<input type="text" class="zavyn-color" data-filter-target="#zavyn-latte-accent-filter" name="%s[latte_accent]" value="%s" />',
            esc_attr(Package::OPTION),
            esc_attr($accent)
        );

        printf(
            '<input type="hidden" id="zavyn-latte-accent-filter" name="%s[latte_accent_filter]" value="%s" />',
            esc_attr(Package::OPTION),
            esc_attr($filter)
        );

        echo '<p class="description">' .
            esc_html__('CSS vars:', Package::TD) .
            ' <code>--latte-accent</code>, <code>--latte-accent-filter</code></p>';
    }

    /** @return array<string,mixed> */
    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Preserve unknown keys
        $existing = get_option(Package::OPTION, []);
        $existing = is_array($existing) ? $existing : [];

        $accent = self::sanitizeHex(
            (string) ($input['accent'] ?? Package::DEFAULTS['accent']),
            Package::DEFAULTS['accent']
        );

        $latte = self::sanitizeHex(
            (string) ($input['latte_accent'] ?? Package::DEFAULTS['latte_accent']),
            Package::DEFAULTS['latte_accent']
        );

        $logo = isset($input['login_logo_id']) ? absint($input['login_logo_id']) : 0;

        $avatar = isset($input['default_avatar_id']) ? absint($input['default_avatar_id']) : 0;
        $force  = !empty($input['default_avatar_force']) ? 1 : 0;

        if ($avatar > 0) {
            $mime = get_post_mime_type($avatar);
            if (!$mime || !str_starts_with((string)$mime, 'image/')) {
                $avatar = 0;
            }
        }

        $out = [
            'accent'              => $accent,
            'accent_filter'       => isset($input['accent_filter'])
                ? sanitize_text_field((string) $input['accent_filter'])
                : Package::DEFAULTS['accent_filter'],

            'latte_accent'        => $latte,
            'latte_accent_filter' => isset($input['latte_accent_filter'])
                ? sanitize_text_field((string) $input['latte_accent_filter'])
                : Package::DEFAULTS['latte_accent_filter'],

            'login_logo_id'        => $logo,
            'default_avatar_id'    => $avatar,
            'default_avatar_force' => $force,
        ];

        return array_merge($existing, $out);
    }

    private static function sanitizeHex(string $hex, string $fallback): string
    {
        $hex = trim($hex);

        if (preg_match('/^#([0-9a-f]{3})$/i', $hex, $m)) {
            $h = $m[1];
            return '#' . $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }

        if (preg_match('/^#([0-9a-f]{6})$/i', $hex)) {
            return strtolower($hex);
        }

        return $fallback;
    }
}
