<?php
declare(strict_types=1);

namespace Zavyn\Security\Audit;

use Zavyn\Core\Services\License;
use Zavyn\Security\Package as SecurityPackage;

final class AuditLog
{
    public const TYPE_LOGIN_FAILED = 'login_failed';
    public const TYPE_LOGIN_OK     = 'login_ok';
    public const TYPE_XMLRPC_HIT   = 'xmlrpc_hit';
    public const TYPE_BLOCKED      = 'blocked';
    public const TYPE_HANDOVER     = 'handover_applied';
    public const TYPE_DIAGNOSTICS  = 'diagnostics_exported';
    public const TYPE_REPORT       = 'report_sent';

    /** Pro feature: keep more than FREE_MAX events. */
    public const PRO_FEATURE = 'audit_history_extended';
    public const FREE_MAX    = 50;
    public const PRO_MAX     = 200;
    public const MAX_USER    = 100; // failed logins may use an email; WordPress user_email is at most 100 characters
    public const MAX_URI     = 255;

    /** @return array<string,mixed> */
    private static function options(): array
    {
        $opt = get_option(SecurityPackage::OPTION, SecurityPackage::DEFAULTS);
        return is_array($opt) ? $opt : (array) SecurityPackage::DEFAULTS;
    }

    private static function isEnabled(): bool
    {
        $o = self::options();
        return !empty($o['audit_enabled']);
    }

    private static function maxEvents(): int
    {
        $o = self::options();
        return self::clampMax((int) ($o['audit_max'] ?? self::FREE_MAX));
    }

    /** Re-applied on read so a lapsed licence also shrinks a stored Pro size. */
    public static function clampMax(int $max): int
    {
        return max(10, min(self::maxAllowed(), $max));
    }

    public static function maxAllowed(): int
    {
        return License::allows(self::PRO_FEATURE) ? self::PRO_MAX : self::FREE_MAX;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function recent(?int $limit = null): array
    {
        global $wpdb;

        $rows = $wpdb->get_col($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like(SecurityPackage::AUDIT_OPTION . '_ev_') . '%'
        ));

        $events = array_values(array_filter(array_map('maybe_unserialize', (array) $rows), 'is_array'));

        // Newest first in UI
        usort($events, static fn(array $a, array $b): int => (int) ($b['seq'] ?? 0) <=> (int) ($a['seq'] ?? 0));

        $n = $limit ?? self::maxEvents();
        if ($n > 0) {
            $events = array_slice($events, 0, $n);
        }

        return $events;
    }

    /**
     * Ring buffer of maxEvents() slot options. The sequence number is taken atomically in SQL, so concurrent
     * requests (brute force) each write their own slot instead of overwriting one shared array.
     *
     * @param array<string,mixed> $data
     */
    public static function add(string $type, array $data = []): void
    {
        if (!self::isEnabled()) {
            return;
        }

        $seq = self::nextSeq();
        if ($seq <= 0) {
            return;
        }

        $row = [
            'seq'  => $seq,
            'ts'   => time(),
            'type' => $type,
            // Caps: attacker-chosen usernames and URIs must not bloat each stored row.
            'user' => mb_substr((string) ($data['user'] ?? ''), 0, self::MAX_USER),
            'ip'   => substr((string) ($data['ip'] ?? self::ip()), 0, 45), // longest IPv6 text form
            'uri'  => mb_substr((string) ($data['uri'] ?? self::uri()), 0, self::MAX_URI),
            'meta' => self::meta((array) ($data['meta'] ?? [])),
        ];

        update_option(SecurityPackage::AUDIT_OPTION . '_ev_' . ($seq % self::maxEvents()), $row, false);
    }

    /**
     * Rows for the diagnostics bundle: failed logins keep no username, since people type passwords and emails
     * into that box, and attempted usernames in meta are dropped too. Core redacts the IPs.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    public static function forDiagnostics(array $rows): array
    {
        foreach ($rows as $i => $row) {
            if (($row['type'] ?? '') === self::TYPE_LOGIN_FAILED) {
                $rows[$i]['user'] = '[redacted]';
            }
            if (is_array($row['meta'] ?? null) && array_key_exists('username', $row['meta'])) {
                $rows[$i]['meta']['username'] = '[redacted]';
            }
        }
        return $rows;
    }

    public static function clear(): void
    {
        global $wpdb;

        $names = $wpdb->get_col($wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like(SecurityPackage::AUDIT_OPTION . '_ev_') . '%'
        ));

        foreach ((array) $names as $name) {
            delete_option((string) $name); // also drops the object cache entry
        }
    }

    /** Atomic increment: MySQL keeps LAST_INSERT_ID(expr) per connection. */
    private static function nextSeq(): int
    {
        global $wpdb;

        $name = SecurityPackage::AUDIT_OPTION . '_seq';
        $sql = $wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID(CAST(option_value AS UNSIGNED) + 1) WHERE option_name = %s",
            $name
        );

        if ((int) $wpdb->query($sql) === 0) {
            $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'no')",
                $name
            ));
            if ((int) $wpdb->query($sql) === 0) {
                return 0;
            }
        }

        return (int) $wpdb->get_var('SELECT LAST_INSERT_ID()');
    }

    private static function uri(): string
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        if ($uri !== '' && str_contains($uri, '?')) {
            $uri = strtok($uri, '?') ?: $uri;
        }
        return $uri;
    }

    private static function ip(): string
    {
        return \Zavyn\Security\Wp\LoginThrottle::ip(); // same client IP rule (zavyn/security/client_ip) as the throttle
    }

    /**
     * @param array<string,mixed> $meta
     * @return array<string,string>
     */
    private static function meta(array $meta): array
    {
        $out = [];
        foreach ($meta as $k => $v) {
            $k = (string) $k;
            if ($k === '') continue;

            if (is_scalar($v) || $v === null) {
                $out[$k] = (string) ($v ?? '');
                continue;
            }
        }

        // Hard cap meta keys
        if (count($out) > 8) {
            $out = array_slice($out, 0, 8, true);
        }

        return $out;
    }
}
