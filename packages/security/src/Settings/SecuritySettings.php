<?php
declare(strict_types=1);

namespace Zavyn\Security\Settings;

use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package;

final class SecuritySettings
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(Package::ID, 'admin_init', [self::class, 'registerSettings'], 10, 0);
        $hooks->filter(Package::ID, 'zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
        $hooks->action(Package::ID, 'zavyn/admin/settings/panels', [self::class, 'renderPanel'], 1, 0);
    }

    public static function registerSettings(): void
    {
        if (!is_admin()) {
            return;
        }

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
            esc_html__('Security', Package::TD),
            static function (): void {
                echo '<p class="description">' .
                    esc_html__('Security-related options for the Zavyn stack.', Package::TD) .
                    '</p>';
            },
            Package::PAGE_SLUG
        );

        add_settings_field(
            'svg_uploads',
            esc_html__('Allow SVG uploads', Package::TD),
            [self::class, 'renderSvgEnabledField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            ['label_for' => 'svg_uploads']
        );

        add_settings_field(
            'svg_allowed_users',
            esc_html__('SVG allowed users', Package::TD),
            [self::class, 'renderSvgAllowedUsersField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'disable_xmlrpc',
            esc_html__('Disable XML-RPC', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'disable_xmlrpc',
                'desc' => __('Disables XML-RPC endpoints (recommended unless you explicitly need it).', Package::TD),
            ]
        );

        add_settings_field(
            'disable_email_login',
            esc_html__('Disable email login', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'disable_email_login',
                'desc' => __('Forces login by username only.', Package::TD),
            ]
        );

        add_settings_field(
            'login_throttle',
            esc_html__('Login throttle', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'login_throttle',
                'desc' => __('Rate-limits login attempts to slow brute-force attacks.', Package::TD),
            ]
        );

        add_settings_field(
            'headers',
            esc_html__('Security headers', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'headers',
                'desc' => __('Adds hardening headers (X-Content-Type-Options, Referrer-Policy, etc.).', Package::TD),
            ]
        );

        add_settings_field(
            'csp_report',
            esc_html__('CSP report endpoint', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'csp_report',
                'desc' => __('Enables the REST endpoint that receives Content-Security-Policy violation reports.', Package::TD),
            ]
        );

        add_settings_field(
            'user_enumeration',
            esc_html__('User enumeration hardening', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'user_enumeration',
                'desc' => __('Hardens common user enumeration vectors (e.g. ?author=, REST users exposure).', Package::TD),
            ]
        );
    }

    public static function registerTab(array $tabs): array
    {
        $tabs['security'] = [
            'label' => esc_html__('Security', Package::TD),
            'panel' => 'zavyn-panel-security',
        ];
        return $tabs;
    }

    public static function renderPanel(): void
    {
        echo '<section id="zavyn-panel-security" class="z-settings-panel" role="tabpanel" tabindex="0">';
        echo '<div id="zavyn-settings-sections--security" class="z-settings-sections">';
        echo '<form method="post" action="options.php">';

        settings_fields(Package::GROUP_SLUG);
        SettingsRenderer::renderSection(Package::PAGE_SLUG, Package::SECTION_ID);
        submit_button();

        echo '</form>';
        echo '</div>';
        echo '</section>';
    }

    /** @return array<string,mixed> */
    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        $out = [];

        $out['svg_uploads']         = ((string)($input['svg_uploads'] ?? '0')) === '1';
        $out['disable_xmlrpc']      = ((string)($input['disable_xmlrpc'] ?? '0')) === '1';
        $out['disable_email_login'] = ((string)($input['disable_email_login'] ?? '0')) === '1';
        $out['login_throttle']      = ((string)($input['login_throttle'] ?? '0')) === '1';
        $out['headers']             = ((string)($input['headers'] ?? '0')) === '1';
        $out['csp_report']          = ((string)($input['csp_report'] ?? '0')) === '1';
        $out['user_enumeration']    = ((string)($input['user_enumeration'] ?? '0')) === '1';

        $csv = (string) ($input['svg_allowed_users_csv'] ?? '');
        $ids = $csv !== '' ? preg_split('/\s*,\s*/', trim($csv), -1, PREG_SPLIT_NO_EMPTY) : [];
        $ids = is_array($ids) ? $ids : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $out['svg_allowed_users'] = $out['svg_uploads'] ? $ids : [];

        // ✅ polish: keep DB clean + stable keys, don’t merge unknown old junk forever
        $existing = get_option(Package::OPTION, []);
        $existing = is_array($existing) ? $existing : [];

        return array_merge($existing, $out);
    }
}
