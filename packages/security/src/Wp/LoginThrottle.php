<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use WP_Error;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package as SecurityPackage;

final class LoginThrottle
{
    private const WINDOW_SECONDS = 10 * MINUTE_IN_SECONDS;
    private const MAX_ATTEMPTS   = 8;

    /** Failed logins per IP across all usernames, so rotating through many known users is also capped. */
    private const IP_MAX_ATTEMPTS = 20;

    private const BASE_LOCK      = 2 * MINUTE_IN_SECONDS;
    private const MAX_LOCK       = 60 * MINUTE_IN_SECONDS;

    public static function register(Hooks $hooks): void
    {
        // Run last: core's username/password check (priority 20) ignores an earlier WP_Error and returns the
        // user when the password is right, so an early lock never stopped a correct guess.
        $hooks->filter(SecurityPackage::ID, 'authenticate', [self::class, 'maybeBlock'], 100, 3);

        // WP core events
        $hooks->action(SecurityPackage::ID, 'wp_login_failed', [self::class, 'onLoginFailed'], 10, 1);
        $hooks->action(SecurityPackage::ID, 'wp_login', [self::class, 'onLoginSuccess'], 10, 2);
    }

    public static function maybeBlock(mixed $user, string $username, string $password)
    {
        $username = trim($username);
        if ($username === '') {
            return $user;
        }

        $now     = time();
        $until   = max((int) get_transient(self::lockKey($username)), (int) get_transient(self::ipLockKey()));

        if ($until > $now) {
            $mins = (int) ceil(($until - $now) / 60);

            return new WP_Error(
                'zavyn_login_throttled',
                sprintf(
                    /* translators: %d: number of minutes the user must wait before next login attempt */
                    __('Too many login attempts. Try again in %d minute(s).', SecurityPackage::TD),
                    max(1, $mins)
                )
            );
        }

        return $user;
    }

    public static function onLoginFailed(string $username): void
    {
        $username = trim($username);
        if ($username === '') {
            return;
        }

        // Unknown usernames -> count per IP only; Known -> per IP+user
        $scopeKey = self::scopeKey($username);

        $cntKey = 'zavyn_login_cnt_' . $scopeKey;
        $count  = (int) get_transient($cntKey);
        $count++;

        set_transient($cntKey, $count, self::WINDOW_SECONDS);

        if ($count >= self::MAX_ATTEMPTS) {
            $lockSeconds = self::computeBackoffLockSeconds();
            set_transient('zavyn_login_lock_' . $scopeKey, time() + $lockSeconds, $lockSeconds);
            delete_transient($cntKey);
        }

        // Global per-IP cap. Not reset by a successful login, so an attacker's own account cannot clear it.
        $ipCntKey = 'zavyn_login_ipcnt_' . self::ipHash();
        $ipCount  = (int) get_transient($ipCntKey) + 1;
        set_transient($ipCntKey, $ipCount, self::WINDOW_SECONDS);

        if ($ipCount >= self::IP_MAX_ATTEMPTS) {
            $lockSeconds = self::computeBackoffLockSeconds();
            set_transient(self::ipLockKey(), time() + $lockSeconds, $lockSeconds);
            delete_transient($ipCntKey);
        }
    }

    private static function ipHash(): string
    {
        return substr(hash('sha256', self::ip()), 0, 32);
    }

    private static function ipLockKey(): string
    {
        return 'zavyn_login_iplock_' . self::ipHash();
    }

    /** @param \WP_User $user */
    public static function onLoginSuccess(string $user_login, $user): void
    {
        $scopeKey = self::scopeKey($user_login);

        delete_transient('zavyn_login_cnt_' . $scopeKey);
        delete_transient('zavyn_login_lock_' . $scopeKey);

        // Reset IP backoff on success
        delete_transient(self::ipStrikeKey());
    }

    private static function scopeKey(string $username): string
    {
        $ip     = self::ip();
        $exists = self::userExists($username);

        // throttle per IP only
        $raw = $exists
            ? ('user|' . strtolower($username) . '|' . $ip)
            : ('ip|' . $ip);

        return substr(hash('sha256', $raw), 0, 32);
    }

    private static function userExists(string $username): bool
    {
        if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return (bool) get_user_by('login', $username);
    }

    private static function computeBackoffLockSeconds(): int
    {
        $k = self::ipStrikeKey();

        $strikes = (int) get_transient($k);
        $strikes = min($strikes + 1, 10);

        set_transient($k, $strikes, DAY_IN_SECONDS);

        $lock = self::BASE_LOCK * (2 ** max(0, $strikes - 1));
        return (int) min(self::MAX_LOCK, $lock);
    }

    private static function ipStrikeKey(): string
    {
        return 'zavyn_login_strikes_' . substr(hash('sha256', self::ip()), 0, 16);
    }

    private static function lockKey(string $username): string
    {
        return 'zavyn_login_lock_' . self::scopeKey($username);
    }

    /**
     * The visitor's IP. Forwarded headers are not trusted by default; a site behind a proxy or CDN that does not
     * restore the visitor IP must return it from zavyn/security/client_ip, or the per-IP lock hits every visitor.
     */
    public static function ip(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $ip = trim((string) apply_filters('zavyn/security/client_ip', $remote));
        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : $remote;
    }
}
