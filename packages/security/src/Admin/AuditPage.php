<?php
declare(strict_types=1);

namespace Zavyn\Security\Admin;

use Zavyn\Core\Admin\Branding;
use Zavyn\Security\Audit\AuditLog;
use Zavyn\Security\Package as SecurityPackage;

/**
 * Read-only audit log under the Zavyn menu, on every environment (the Debug panel is development-only).
 * Shows what AuditLog::recent() returns, so the free (50) and Pro (200) history sizes apply unchanged.
 */
final class AuditPage
{
    public const SLUG = 'zavyn-audit';

    public static function register(): void
    {
        add_action('zavyn/admin/menu', [self::class, 'addPage']);
    }

    public static function addPage(string $parent): void
    {
        add_submenu_page(
            $parent,
            __('Audit log', SecurityPackage::TD),
            __('Audit log', SecurityPackage::TD),
            'manage_options',
            self::SLUG,
            [self::class, 'render'],
            20
        );
    }

    public static function url(): string
    {
        return admin_url('admin.php?page=' . self::SLUG);
    }

    public static function label(string $type): string
    {
        return match ($type) {
            AuditLog::TYPE_LOGIN_FAILED => __('Failed login', SecurityPackage::TD),
            AuditLog::TYPE_LOGIN_OK     => __('Login', SecurityPackage::TD),
            AuditLog::TYPE_XMLRPC_HIT   => __('XML-RPC call', SecurityPackage::TD),
            AuditLog::TYPE_BLOCKED      => __('Blocked request', SecurityPackage::TD),
            AuditLog::TYPE_HANDOVER     => __('Handover profile applied', SecurityPackage::TD),
            AuditLog::TYPE_DIAGNOSTICS  => __('Diagnostics bundle downloaded', SecurityPackage::TD),
            AuditLog::TYPE_REPORT       => __('Hardening report emailed', SecurityPackage::TD),
            default                     => $type,
        };
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', SecurityPackage::TD), 403);
        }

        $events = AuditLog::recent();

        echo '<div class="wrap z-audit">';
        echo '<h1>' . esc_html__('Audit log', SecurityPackage::TD) . '</h1>';
        echo '<p class="description">' . esc_html(sprintf(
            /* translators: 1: number of events shown, 2: menu name, "Zavyn" or the agency's white-label name */
            __('Showing the latest %1$d events. Change how many are kept under %2$s → Security.', SecurityPackage::TD),
            count($events),
            Branding::name()
        ));
        if (AuditLog::maxAllowed() <= AuditLog::FREE_MAX) {
            echo ' ' . esc_html(sprintf(
                /* translators: 1: free maximum, 2: Pro maximum */
                __('Free sites keep up to %1$d events; Zavyn Pro keeps up to %2$d.', SecurityPackage::TD),
                AuditLog::FREE_MAX,
                AuditLog::PRO_MAX
            ));
        }
        echo '</p>';

        if ($events === []) {
            echo '<p>' . esc_html__('No audit events recorded.', SecurityPackage::TD) . '</p></div>';
            return;
        }

        echo '<table class="widefat striped"><thead><tr>';
        foreach ([__('Time', SecurityPackage::TD), __('Event', SecurityPackage::TD), __('User', SecurityPackage::TD), __('IP address', SecurityPackage::TD), __('Address', SecurityPackage::TD), __('Details', SecurityPackage::TD)] as $th) {
            echo '<th scope="col">' . esc_html($th) . '</th>';
        }
        echo '</tr></thead><tbody>';

        foreach ($events as $e) {
            $ts = (int) ($e['ts'] ?? 0);
            $details = [];
            foreach ((array) ($e['meta'] ?? []) as $k => $v) {
                if ((string) $v !== '') {
                    $details[] = $k . '=' . $v;
                }
            }
            echo '<tr>';
            echo '<td>' . esc_html($ts > 0 ? wp_date('Y-m-d H:i:s', $ts) : '—') . '</td>';
            echo '<td>' . esc_html(self::label((string) ($e['type'] ?? ''))) . '</td>';
            echo '<td>' . esc_html((string) ($e['user'] ?? '') ?: '—') . '</td>';
            echo '<td><code>' . esc_html((string) ($e['ip'] ?? '') ?: '—') . '</code></td>';
            echo '<td><code>' . esc_html((string) ($e['uri'] ?? '') ?: '—') . '</code></td>';
            echo '<td><small>' . esc_html($details !== [] ? implode(', ', $details) : '—') . '</small></td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
    }
}
