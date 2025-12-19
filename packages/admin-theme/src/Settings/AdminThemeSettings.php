<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Settings;

use Zavyn\AdminTheme\Package;
use Zavyn\AdminTheme\Support\Assets;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Support\Hooks;

final class AdminThemeSettings
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(Package::ID, 'admin_init', [self::class, 'registerSettings'], 10, 0);
        $hooks->action(Package::ID, 'admin_enqueue_scripts', [self::class, 'enqueueSettingsAssets'], 20, 1);
        $hooks->filter(Package::ID, 'zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
        $hooks->action(Package::ID, 'zavyn/admin/settings/panels', [self::class, 'renderPanel'], 10, 0);
    }

    public static function registerSettings(): void
    {
        register_setting(
            Package::GROUP_SLUG,
            Package::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
                'default'           => Package::DEFAULTS,
            ]
        );

        add_settings_section(
            Package::SECTION_ID,
            esc_html__('Admin Theme', Package::TD),
            static function (): void {
                echo '<p class="description">' .
                    esc_html__('WP Admin changes for styles and other variables.', Package::TD) .
                    '</p>';
            },
            Package::PAGE_SLUG
        );

        add_settings_field(
            'zavyn_admin_theme_accent',
            esc_html__('For dark background', Package::TD),
            [self::class, 'renderAccentField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'zavyn_admin_theme_latte_accent',
            esc_html__('For light background color', Package::TD),
            [self::class, 'renderLatteAccentField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'login_logo_id',
            esc_html__('Admin screen logo', Package::TD),
            [self::class, 'renderLoginLogoField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            ['label_for' => 'login_logo_id']
        );
    }

    public static function registerTab(array $tabs): array
    {
        $tabs['admin-theme'] = [
            'label' => esc_html__('Admin theme', Package::TD),
            'panel' => 'zavyn-panel-admin-theme',
        ];
        return $tabs;
    }

    public static function renderPanel(): void
    {
        if (!Capabilities::canManageZavyn()) {
            echo '<p class="description">' . esc_html__('You do not have permission to manage Zavyn settings.', Package::TD) . '</p>';
            return;
        }

        echo '<section id="zavyn-panel-admin-theme" class="z-panel z-settings-panel" role="tabpanel" tabindex="0">';
        echo '<div id="zavyn-settings-sections--admin-theme" class="z-settings-sections">';
        echo '<form method="post" action="options.php">';

        settings_fields(Package::GROUP_SLUG);
        SettingsRenderer::renderSection(Package::PAGE_SLUG, Package::SECTION_ID);
        submit_button();

        echo '</form>';
        echo '</div>';
        echo '</section>';
    }

    private static function option(): array
    {
        $opt = get_option(Package::OPTION, []);
        return wp_parse_args(is_array($opt) ? $opt : [], Package::DEFAULTS);
    }

    public static function renderLoginLogoField(): void
    {
        $opt = self::option();
        $id  = (int) ($opt['login_logo_id'] ?? 0);
        $url = $id ? wp_get_attachment_url($id) : '';
        ?>
        <div class="z-media-field" data-target="login_logo_id">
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

    public static function renderAccentField(): void
    {
        $opt    = self::option();
        $accent = (string) $opt['accent'];
        $filter = (string) $opt['accent_filter'];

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
        $accent = (string) $opt['latte_accent'];
        $filter = (string) $opt['latte_accent_filter'];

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

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        $accent = self::sanitizeHex((string) ($input['accent'] ?? Package::DEFAULTS['accent']), Package::DEFAULTS['accent']);
        $latte  = self::sanitizeHex((string) ($input['latte_accent'] ?? Package::DEFAULTS['latte_accent']), Package::DEFAULTS['latte_accent']);
        $logo   = isset($input['login_logo_id']) ? absint($input['login_logo_id']) : 0;

        return [
            'accent'              => $accent,
            'accent_filter'       => isset($input['accent_filter'])
                ? sanitize_text_field((string) $input['accent_filter'])
                : Package::DEFAULTS['accent_filter'],

            'latte_accent'        => $latte,
            'latte_accent_filter' => isset($input['latte_accent_filter'])
                ? sanitize_text_field((string) $input['latte_accent_filter'])
                : Package::DEFAULTS['latte_accent_filter'],

            'login_logo_id'       => $logo,
        ];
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

    public static function enqueueSettingsAssets(string $hook): void
    {
        if ($hook !== 'toplevel_page_zavyn' || !Screen::isZavynSettingsPage()) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        wp_enqueue_script(
            'zavyn-admin-theme-accent-settings',
            Assets::url('assets/dist/js/accent-settings.js'),
            ['wp-color-picker', 'jquery'],
            null,
            true
        );

        wp_enqueue_media();
        wp_enqueue_script(
            'zavyn-admin-theme-media-settings',
            Assets::url('assets/dist/js/media-settings.js'),
            ['jquery', 'media-editor'],
            null,
            true
        );
    }
}
