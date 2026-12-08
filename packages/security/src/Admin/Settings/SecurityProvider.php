<?php
declare(strict_types=1);

namespace Zavyn\Security\Admin\Settings;

use Zavyn\Security\Audit\AuditLog;
use Zavyn\Security\Admin\AuditPage;
use Zavyn\Security\Package as SecurityPackage;

use Zavyn\Core\Admin\Settings\Contracts\SettingsProvider;
use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\Section;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;
use Zavyn\Core\Admin\Settings\Schema\DTO\Tab;

final class SecurityProvider implements SettingsProvider
{
    public static function settings(): SettingsMeta
    {
        return new SettingsMeta(
            option: SecurityPackage::OPTION,
            group: SecurityPackage::GROUP_SLUG,
            page: SecurityPackage::PAGE_SLUG,
            defaults: SecurityPackage::DEFAULTS,
            sanitize: [SecuritySanitizer::class, 'sanitize'],
            panelId: 'zavyn-panel-security'
        );
    }

    public static function tabs(): array
    {
        return [
            new Tab(
                id: 'security',
                label: esc_html__('Security', SecurityPackage::TD),
                priority: 10,
                panelId: 'zavyn-panel-security'
            ),
        ];
    }

    public static function sections(): array
    {
        return [
            new Section(
                id: SecurityPackage::SECTION_ID,
                tabId: 'security',
                title: esc_html__('Security', SecurityPackage::TD),
                description: esc_html__('Security-related options for the Zavyn stack.', SecurityPackage::TD),
                priority: 10
            ),
        ];
    }

    public static function fields(): array
    {
        $auditHelp = AuditLog::maxAllowed() > AuditLog::FREE_MAX
            ? esc_html__('How many events to keep (ring buffer). Recommended: 50.', SecurityPackage::TD)
            : esc_html__('How many events to keep (ring buffer), up to 50. Zavyn Pro keeps up to 200.', SecurityPackage::TD);

        return [
            self::toggle(
                'svg_uploads',
                10,
                esc_html__('Allow SVG uploads', SecurityPackage::TD),
                esc_html__('SVG is XML and can be unsafe. Only enable for trusted users.', SecurityPackage::TD)
            ),

            new Field(
                id: 'svg_allowed_users',
                sectionId: SecurityPackage::SECTION_ID,
                label: esc_html__('Users allowed to upload SVG files', SecurityPackage::TD),
                type: 'user_picker',
                default: (array) (SecurityPackage::DEFAULTS['svg_allowed_users'] ?? []),
                args: [
                    'csv_key'       => 'svg_allowed_users_csv',
                    'placeholder'   => esc_attr__('Search users…', SecurityPackage::TD),
                    'no_users_text' => esc_attr__('No users selected', SecurityPackage::TD),
                    'remove_label'  => esc_attr__('Remove', SecurityPackage::TD),
                    'help'          => esc_html__('Only these users can upload SVG.', SecurityPackage::TD),
                    'desc'          => esc_html__('Only these users can upload SVG.', SecurityPackage::TD),
                ],
                priority: 20
            ),

            self::toggle(
                'xmlrpc_harden',
                30,
                esc_html__('XML-RPC hardening', SecurityPackage::TD),
                esc_html__('Rate-limits XML-RPC auth and protects system.multicall to reduce brute-force abuse.', SecurityPackage::TD)
            ),

            self::toggle(
                'xmlrpc_block_pingbacks',
                40,
                esc_html__('Block XML-RPC pingbacks', SecurityPackage::TD),
                esc_html__('Disables pingback methods and removes X-Pingback header (common abuse vector).', SecurityPackage::TD)
            ),

            self::toggle(
                'xmlrpc_limited_mode',
                50,
                esc_html__('Limit XML-RPC methods', SecurityPackage::TD),
                esc_html__('Allows only wp.* + jetpack.* + system.* XML-RPC methods (may affect legacy clients).', SecurityPackage::TD)
            ),

            self::toggle(
                'disable_email_login',
                60,
                esc_html__('Disable email login', SecurityPackage::TD),
                esc_html__('Forces login by username only.', SecurityPackage::TD)
            ),

            self::toggle(
                'login_throttle',
                70,
                esc_html__('Login throttle', SecurityPackage::TD),
                esc_html__('Rate-limits login attempts to slow brute-force attacks.', SecurityPackage::TD)
            ),

            self::toggle(
                'headers',
                80,
                esc_html__('Security headers', SecurityPackage::TD),
                esc_html__('Adds hardening headers (X-Content-Type-Options, Referrer-Policy, etc.).', SecurityPackage::TD)
            ),

            self::toggle(
                'csp_report',
                90,
                esc_html__('CSP report endpoint', SecurityPackage::TD),
                esc_html__('Enables the REST endpoint that receives Content-Security-Policy violation reports.', SecurityPackage::TD)
            ),

            self::toggle(
                'user_enumeration',
                100,
                esc_html__('User enumeration hardening', SecurityPackage::TD),
                esc_html__('Hardens common user enumeration vectors (e.g. ?author=, REST users exposure).', SecurityPackage::TD)
            ),

            self::toggle(
                'audit_enabled',
                110,
                esc_html__('Audit log', SecurityPackage::TD),
                esc_html__('Stores the last events (login failures/success, XML-RPC hits, blocked requests).', SecurityPackage::TD)
                    . ' <a href="' . esc_url(AuditPage::url()) . '">' . esc_html__('View the audit log', SecurityPackage::TD) . '</a>'
            ),

            new Field(
                id: 'audit_max',
                sectionId: SecurityPackage::SECTION_ID,
                label: esc_html__('Audit log size', SecurityPackage::TD),
                type: 'number',
                default: (int) (SecurityPackage::DEFAULTS['audit_max'] ?? 50),
                args: [
                    'min'  => 10,
                    'max'  => AuditLog::PRO_MAX, // not maxAllowed(): a stored Pro value above it would block the form after a licence lapse
                    'step' => 1,
                    'help' => $auditHelp,
                    'desc' => $auditHelp,
                ],
                priority: 120
            ),
        ];
    }

    private static function toggle(string $id, int $priority, string $label, string $desc): Field
    {
        return new Field(
            id: $id,
            sectionId: SecurityPackage::SECTION_ID,
            label: $label,
            type: 'toggle',
            default: (int) (SecurityPackage::DEFAULTS[$id] ?? 0),
            args: [
                'help' => $desc,
                'desc' => $desc,
            ],
            priority: $priority
        );
    }
}
