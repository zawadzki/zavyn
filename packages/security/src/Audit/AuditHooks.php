<?php
declare(strict_types=1);

namespace Zavyn\Security\Audit;

final class AuditHooks
{
    public static function register(): void
    {
        // XML-RPC method logger
        add_filter('wp_xmlrpc_server_class', static function (string $class): string {
            if (!defined('XMLRPC_REQUEST') || !XMLRPC_REQUEST) {
                return $class;
            }

            return ZavynXmlRpcServer::class;
        }, 1);

        // Failed login (also fires for XML-RPC auth failures)
        add_action('wp_login_failed', static function (string $username): void {
            $isXmlrpc = defined('XMLRPC_REQUEST') && XMLRPC_REQUEST;

            AuditLog::add(AuditLog::TYPE_LOGIN_FAILED, [
                'user' => $username,
                'meta' => [
                    'reason' => $isXmlrpc ? 'xmlrpc_auth_failed' : 'wp_login_failed',
                ],
            ]);
        }, 10, 1);

        // Diagnostics bundle downloaded (core, Debug panel): who took a copy of the site's configuration
        add_action('zavyn/diagnostics/exported', static function (): void {
            AuditLog::add(AuditLog::TYPE_DIAGNOSTICS, ['user' => wp_get_current_user()->user_login]);
        }, 10, 0);

        // The last 20 audit events go into the bundle; core redacts their IP addresses.
        add_filter('zavyn/diagnostics/bundle', static function (array $bundle): array {
            $bundle['audit'] = AuditLog::forDiagnostics(AuditLog::recent(20));
            return $bundle;
        });

        // Handover profile applied (core, Settings page)
        add_action('zavyn/handover/applied', static function (array $written, bool $hardening, array $skipped = [], string $profile = ''): void {
            AuditLog::add(AuditLog::TYPE_HANDOVER, [
                'user' => wp_get_current_user()->user_login,
                'meta' => [
                    'options'   => implode(',', array_map('strval', $written)),
                    'hardening' => $hardening ? 'recommended' : 'none',
                    'skipped'   => implode(',', array_map('strval', $skipped)), // sections whose plugin did not run
                    'profile'   => $profile, // saved profile name (Agency library); '' for a profile file
                ],
            ]);
        }, 10, 4);

        // Hardening report emailed (core, WP-Cron): the number of recipients only, never their addresses
        add_action('zavyn/report/sent', static function (int $recipients): void {
            AuditLog::add(AuditLog::TYPE_REPORT, ['meta' => ['recipients' => (string) $recipients]]);
        }, 10, 1);

        // Successful login
        add_action('wp_login', static function (string $user_login, $user): void {
            AuditLog::add(AuditLog::TYPE_LOGIN_OK, [
                'user' => $user_login,
                'meta' => [
                    'user_id' => is_object($user) && isset($user->ID) ? (string) $user->ID : '',
                ],
            ]);
        }, 10, 2);

        // Fallback
        add_action('xmlrpc_call', static function (string $method): void {
            AuditLog::add(AuditLog::TYPE_XMLRPC_HIT, [
                'meta' => [
                    'method' => $method,
                ],
            ]);
        }, 10, 1);
    }

    // Helper
    public static function blocked(string $reason, array $meta = []): void
    {
        $meta = array_merge(['reason' => $reason], $meta);

        AuditLog::add(AuditLog::TYPE_BLOCKED, [
            'meta' => $meta,
        ]);
    }
}
