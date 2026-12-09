<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

/**
 * Pro licence: a key, a remote provider (EDD Software Licensing by default) and the last verdict stored in
 * STATE_OPTION. Pro needs a licence server URL (ZAVYN_LICENSE_SERVER or zavyn/license/server_url), an active
 * verdict for the current key, and a successful check within GRACE seconds.
 */
final class License
{
    public const OPTION = 'zavyn_license_key';
    public const STATE_OPTION = 'zavyn_license_state';
    public const GRACE = 7 * 86400; // offline grace: Pro survives an unreachable server for 7 days after the last good check

    public const ACTIVE = 'active';
    public const EXPIRED = 'expired';
    public const SITE_LIMIT = 'site_limit';
    public const DISABLED = 'disabled';
    public const INACTIVE = 'inactive';
    public const INVALID = 'invalid';
    public const UNREACHABLE = 'unreachable';
    public const NO_SERVER = 'no_server';

    public const CRON = 'zavyn_license_check';
    /** Agency tier: Pro bought at one of the store prices in zavyn/license/agency_price_ids. */
    public const AGENCY = 'agency';

    /**
     * Daily re-check, so Pro does not lapse when the grace period ends. Runs on every request, not only in
     * wp-admin, because wp-cron requests are not admin requests; mu-plugins have no activation hook to schedule from.
     */
    public static function registerCron(): void
    {
        add_action(self::CRON, static function (): void {
            if (self::state() !== []) {
                self::check();
            }
        });

        if (self::state() !== [] && !wp_next_scheduled(self::CRON)) {
            wp_schedule_event(time() + 86400, 'daily', self::CRON);
        }
    }

    public static function key(): string
    {
        $key = get_option(self::OPTION, '');
        return is_string($key) ? trim($key) : '';
    }

    /**
     * Last stored verdict: status, expires, key_hash, checked_at, ok_at (last active answer), last_error.
     *
     * @return array<string,mixed>
     */
    public static function state(): array
    {
        $s = get_option(self::STATE_OPTION, []);
        return is_array($s) ? $s : [];
    }

    public static function isPro(): bool
    {
        $s = self::state();
        $local = self::provider() !== null
            && ($s['status'] ?? '') === self::ACTIVE
            && hash_equals((string) ($s['key_hash'] ?? ''), self::keyHash())
            && time() - (int) ($s['ok_at'] ?? 0) <= self::GRACE;

        return (bool) apply_filters('zavyn/license/is_pro', $local, self::key());
    }

    /**
     * Agency: Pro, and the store price of the licence (EDD price_id, kept from the last answer) is one of the IDs in
     * zavyn/license/agency_price_ids. With no IDs set, no site is Agency.
     */
    public static function isAgency(): bool
    {
        $ids = array_map('strval', (array) apply_filters('zavyn/license/agency_price_ids', []));
        $price = (string) (self::state()['price_id'] ?? '');
        return $price !== '' && in_array($price, $ids, true) && self::isPro();
    }

    /**
     * A feature is Pro when its default is declared as ['default' => ..., 'requires_pro' => true]
     * in zavyn/features/defaults. Unknown and free features are always allowed. AGENCY needs the Agency tier.
     */
    public static function allows(string $feature): bool
    {
        if ($feature === self::AGENCY) {
            return self::isAgency();
        }
        $def = Features::defaults()[$feature] ?? null;
        $requiresPro = is_array($def) && !empty($def['requires_pro']);

        return !$requiresPro || self::isPro();
    }

    /** Where to buy Pro (zavyn/pro/checkout_url), or '' when none is set or this site is already Pro. */
    public static function upgradeUrl(): string
    {
        $url = esc_url_raw(trim((string) apply_filters('zavyn/pro/checkout_url', '')));
        return $url !== '' && !self::isPro() ? $url : '';
    }

    public static function serverUrl(): string
    {
        $url = defined('ZAVYN_LICENSE_SERVER') ? (string) constant('ZAVYN_LICENSE_SERVER') : '';
        return trim((string) apply_filters('zavyn/license/server_url', $url));
    }

    public static function provider(): ?LicenseProvider
    {
        $url = self::serverUrl();
        $itemId = (int) apply_filters('zavyn/license/item_id', defined('ZAVYN_LICENSE_ITEM_ID') ? (int) constant('ZAVYN_LICENSE_ITEM_ID') : 0);
        $provider = apply_filters('zavyn/license/provider', $url === '' ? null : new EddLicenseProvider($url, $itemId), $url);

        return $provider instanceof LicenseProvider ? $provider : null;
    }

    /** Saves the key and activates this site with the provider. @return array<string,mixed> the new state */
    public static function activate(string $key): array
    {
        update_option(self::OPTION, trim($key), false);
        $state = self::remote('activate');
        Updates::flush();
        return $state;
    }

    /** Re-checks the stored key (T-13 runs this daily). @return array<string,mixed> the new state */
    public static function check(): array
    {
        return self::remote('check');
    }

    /**
     * Frees this site's activation and clears the local verdict. The key stays stored. The local state is
     * cleared even when the server cannot be reached, so Pro always stops here.
     *
     * @return array{status:string} the provider's answer
     */
    public static function deactivate(): array
    {
        $provider = self::provider();
        $result = ($provider !== null && self::key() !== '')
            ? $provider->deactivate(self::key(), home_url())
            : ['status' => self::NO_SERVER];

        delete_option(self::STATE_OPTION);
        wp_clear_scheduled_hook(self::CRON);
        Updates::flush();
        return $result;
    }

    /** @return array<string,mixed> */
    private static function remote(string $action): array
    {
        $provider = self::provider();
        if ($provider === null) {
            return ['status' => self::NO_SERVER];
        }

        $key = self::key();
        $result = $key === '' ? ['status' => self::INVALID] : $provider->{$action}($key, home_url());
        $status = (string) ($result['status'] ?? self::UNREACHABLE);
        $prev = self::state();

        if ($status === self::UNREACHABLE && hash_equals((string) ($prev['key_hash'] ?? ''), self::keyHash())) {
            // Offline: keep the last verdict and its ok_at, so the grace period counts from the last good answer.
            $state = ['checked_at' => time(), 'last_error' => self::UNREACHABLE] + $prev;
        } else {
            $state = [
                'status'     => $status,
                'expires'    => (string) ($result['expires'] ?? ''),
                'price_id'   => (string) ($result['price_id'] ?? ''),
                'key_hash'   => self::keyHash(),
                'checked_at' => time(),
                'ok_at'      => $status === self::ACTIVE ? time() : 0,
                'last_error' => $status === self::ACTIVE ? '' : $status,
            ];
        }

        update_option(self::STATE_OPTION, $state, true);
        return $state;
    }

    private static function keyHash(): string
    {
        return hash('sha256', self::key());
    }
}
