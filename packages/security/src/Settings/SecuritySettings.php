<?php
declare(strict_types=1);

namespace Zavyn\Security\Settings;

use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package;

final class SecuritySettings
{
    public static function register(Hooks $hooks): void
    {
        if (!Capabilities::canManageZavyn()) {
            return;
        }

        $hooks->action(Package::ID, 'admin_init', [self::class, 'registerFields'], 10, 0);
        $hooks->filter(Package::ID, 'zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
        $hooks->action(Package::ID, 'zavyn/admin/settings/panels', [self::class, 'renderPanel'], 1, 0);
    }

    public static function registerFields(): void
    {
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
            [SecuritySettingsFields::class, 'renderSvgEnabledField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            ['label_for' => 'svg_uploads']
        );

        add_settings_field(
            'svg_allowed_users',
            esc_html__('Users allowed to upload SVG files', Package::TD),
            [SecuritySettingsFields::class, 'renderSvgAllowedUsersField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'xmlrpc_harden',
            esc_html__('XML-RPC hardening', Package::TD),
            [SecuritySettingsFields::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'xmlrpc_harden',
                'desc' => __('Rate-limits XML-RPC auth and protects system.multicall to reduce brute-force abuse.', Package::TD),
            ]
        );

        add_settings_field(
            'xmlrpc_block_pingbacks',
            esc_html__('Block XML-RPC pingbacks', Package::TD),
            [SecuritySettingsFields::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'xmlrpc_block_pingbacks',
                'desc' => __('Disables pingback methods and removes X-Pingback header (common abuse vector).', Package::TD),
            ]
        );

        add_settings_field(
            'xmlrpc_limited_mode',
            esc_html__('Limit XML-RPC methods', Package::TD),
            [SecuritySettingsFields::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'xmlrpc_limited_mode',
                'desc' => __('Allows only wp.* + jetpack.* + system.* XML-RPC methods (may affect legacy clients).', Package::TD),
            ]
        );

        add_settings_field(
            'disable_email_login',
            esc_html__('Disable email login', Package::TD),
            [SecuritySettingsFields::class, 'renderToggleField'],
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
            [SecuritySettingsFields::class, 'renderToggleField'],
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
            [SecuritySettingsFields::class, 'renderToggleField'],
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
            [SecuritySettingsFields::class, 'renderToggleField'],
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
            [SecuritySettingsFields::class, 'renderToggleField'],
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
}
