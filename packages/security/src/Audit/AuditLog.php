<?php
declare(strict_types=1);

namespace Zavyn\Security\Audit;

use Zavyn\Security\Package as SecurityPackage;

final class AuditLog
{
    public const TYPE_LOGIN_FAILED = 'login_failed';
    public const TYPE_LOGIN_OK     = 'login_ok';
    public const TYPE_XMLRPC_HIT   = 'xmlrpc_hit';
    public const TYPE_BLOCKED      = 'blocked';
    private static bool $suspended = false;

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
        $max = (int) ($o['audit_max'] ?? 50);
        return max(10, min(200, $max));
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function recent(?int $limit = null): array
    {
        $o = self::options();
        $events = (array) ($o['audit_events'] ?? []);
        $events = array_values(array_filter($events, 'is_array'));

        // Newest first in UI, but storage is oldest to newest
        $events = array_reverse($events);

        $n = $limit ?? self::maxEvents();
        if ($n > 0) {
            $events = array_slice($events, 0, $n);
        }

        return $events;
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function add(string $type, array $data = []): void
    {
        if (self::$suspended) {
            return;
        }

        if (!self::isEnabled()) {
            return;
        }

        $o = self::options();

        $events = (array) ($o['audit_events'] ?? []);
        $events = array_values(array_filter($events, 'is_array'));

        $row = [
            'ts'   => time(),
            'type' => $type,
            'user' => (string) ($data['user'] ?? ''),
            'ip'   => (string) ($data['ip'] ?? self::ip()),
            'uri'  => (string) ($data['uri'] ?? self::uri()),
            'meta' => self::meta((array) ($data['meta'] ?? [])),
        ];

        $events[] = $row;

        $max = self::maxEvents();
        if (count($events) > $max) {
            $events = array_slice($events, -$max); // keep last $max
        }

        $o['audit_events'] = $events;

        // Keep it as a single option write
        update_option(SecurityPackage::OPTION, $o, false);
    }

    public static function suspend(bool $on = true): void
    {
        self::$suspended = $on;
    }

    public static function clear(): void
    {
        $o = self::options();
        $o['audit_events'] = [];
        update_option(SecurityPackage::OPTION, $o, false);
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
        // Safest default: REMOTE_ADDR only
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        return $ip;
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
