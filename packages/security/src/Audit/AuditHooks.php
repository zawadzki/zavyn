<?php
declare(strict_types=1);

namespace Zavyn\Security\Audit;

final class AuditHooks
{
    public static function register(): void
    {
        // Failed login
        add_action('wp_login_failed', static function (string $username): void {
            AuditLog::add(AuditLog::TYPE_LOGIN_FAILED, [
                'user' => $username,
                'meta' => [
                    'reason' => 'wp_login_failed',
                ],
            ]);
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

        // XML-RPC hits: method name
        add_action('xmlrpc_call', static function (string $method): void {
            AuditLog::add(AuditLog::TYPE_XMLRPC_HIT, [
                'meta' => [
                    'method' => $method,
                ],
            ]);
        }, 10, 1);
    }

    /**
     * Convenience helper for your own blockers.
     *
     * @param array<string,mixed> $meta
     */
    public static function blocked(string $reason, array $meta = []): void
    {
        $meta = array_merge(['reason' => $reason], $meta);

        AuditLog::add(AuditLog::TYPE_BLOCKED, [
            'meta' => $meta,
        ]);
    }
}
