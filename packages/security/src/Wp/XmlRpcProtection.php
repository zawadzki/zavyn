<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use WP_Error;
use WP_User;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Admin\Settings\SecurityOptions;
use Zavyn\Security\Audit\AuditHooks;

final class XmlRpcProtection
{
    private const AUTH_WINDOW_SECONDS = 600; // 10 min
    private const AUTH_MAX_ATTEMPTS   = 15;  // per IP+username

    private const MULTICALL_MAX_CALLS_PER_REQUEST   = 25;
    private const MULTICALL_WINDOW_SECONDS          = 60; // 1 min
    private const MULTICALL_MAX_REQUESTS_PER_WINDOW = 20; // per IP

    private const XMLRPC_ELEMENT_LIMIT = 2000;

    public static function register(Hooks $hooks): void
    {
        $hooks->filter('security', 'xmlrpc_methods', [self::class, 'filterMethods'], 20, 1);
        $hooks->filter('security', 'xmlrpc_element_limit', [self::class, 'elementLimit'], 20, 1);
        $hooks->filter('security', 'wp_headers', [self::class, 'filterHeaders'], 20, 1);
        $hooks->filter('security', 'authenticate', [self::class, 'limitXmlrpcAuth'], 50, 3);
        $hooks->action('security', 'xmlrpc_call', [self::class, 'protectMulticall'], 20, 3);
    }

    /**
     * @param array<string, callable> $methods
     * @return array<string, callable>
     */
    public static function filterMethods(array $methods): array
    {
        if (SecurityOptions::enabled('xmlrpc_block_pingbacks')) {
            unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks']);
        }

        // Optional strict mode: reduce method surface area
        if (SecurityOptions::enabled('xmlrpc_limited_mode')) {
            foreach (array_keys($methods) as $name) {
                $ok =
                    self::startsWith($name, 'wp.') ||
                    self::startsWith($name, 'jetpack.') ||
                    in_array($name, ['system.listMethods', 'system.getCapabilities', 'system.multicall'], true);

                if (!$ok) {
                    unset($methods[$name]);
                }
            }
        }

        return $methods;
    }

    public static function elementLimit(int $limit): int
    {
        return SecurityOptions::enabled('xmlrpc_harden')
            ? self::XMLRPC_ELEMENT_LIMIT
            : $limit;
    }

    /**
     * @param array<string,string> $headers
     * @return array<string,string>
     */
    public static function filterHeaders(array $headers): array
    {
        if (!SecurityOptions::enabled('xmlrpc_block_pingbacks')) {
            return $headers;
        }

        foreach (['X-Pingback', 'x-pingback'] as $k) {
            if (isset($headers[$k])) {
                unset($headers[$k]);
            }
        }

        return $headers;
    }

    /**
     * @param WP_User|WP_Error|null $user
     * @return WP_User|WP_Error|null
     */
    public static function limitXmlrpcAuth($user, string $username, string $password)
    {
        if (!SecurityOptions::enabled('xmlrpc_harden')) {
            return $user;
        }

        if (!defined('XMLRPC_REQUEST') || !XMLRPC_REQUEST) {
            return $user;
        }

        $username = trim($username);
        if ($username === '') {
            return $user;
        }

        $ip  = self::clientIp();
        $key = self::key('auth', $ip . '|' . strtolower($username));

        if (self::isRateLimited($key, self::AUTH_MAX_ATTEMPTS)) {
            AuditHooks::blocked('xmlrpc_auth_rate_limited', [
                'username' => $username,
            ]);

            return new WP_Error(
                'zavyn_xmlrpc_rate_limited',
                __('XML-RPC authentication temporarily blocked. Try again later.', 'zavyn-security')
            );
        }

        // Increment on failures
        if ($user instanceof WP_Error) {
            self::bump($key, self::AUTH_WINDOW_SECONDS);
        }

        // Reset on success
        if ($user instanceof WP_User) {
            self::reset($key);
        }

        return $user;
    }

    public static function protectMulticall(string $name, $args, $server): void
    {
        if (!SecurityOptions::enabled('xmlrpc_harden')) {
            return;
        }

        if ($name !== 'system.multicall') {
            return;
        }

        $ip = self::clientIp();

        $calls = 0;
        if (is_array($args) && isset($args[0]) && is_array($args[0])) {
            $calls = count($args[0]);
        }

        // Hard cap per request
        if ($calls > self::MULTICALL_MAX_CALLS_PER_REQUEST) {
            AuditHooks::blocked('xmlrpc_multicall_too_many_calls', [
                'calls' => (string) $calls,
            ]);

            if (is_object($server) && method_exists($server, 'error')) {
                $server->error(429, __('Too many XML-RPC calls in one request.', 'zavyn-security'));
            }
            exit;
        }

        // Rate-limit multicall requests per IP
        $key = self::key('multicall', $ip);

        if (self::isRateLimited($key, self::MULTICALL_MAX_REQUESTS_PER_WINDOW)) {
            AuditHooks::blocked('xmlrpc_multicall_rate_limited', [
                'window' => (string) self::MULTICALL_WINDOW_SECONDS,
            ]);

            if (is_object($server) && method_exists($server, 'error')) {
                $server->error(429, __('XML-RPC multicall temporarily blocked. Try again later.', 'zavyn-security'));
            }
            exit;
        }

        self::bump($key, self::MULTICALL_WINDOW_SECONDS);
    }

    private static function clientIp(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return $ip !== '' ? $ip : '0.0.0.0';
    }

    private static function key(string $scope, string $id): string
    {
        return 'zavyn_xmlrpc_' . $scope . '_' . substr(hash('sha256', $id), 0, 16);
    }

    private static function bump(string $key, int $ttl): void
    {
        $n = (int) get_transient($key);
        set_transient($key, $n + 1, $ttl);
    }

    private static function reset(string $key): void
    {
        delete_transient($key);
    }

    private static function isRateLimited(string $key, int $max): bool
    {
        return ((int) get_transient($key)) >= $max;
    }

    private static function startsWith(string $haystack, string $prefix): bool
    {
        // PHP 8+ has str_starts_with; keeping this avoids any edge deployment issues.
        return strncmp($haystack, $prefix, strlen($prefix)) === 0;
    }
}
