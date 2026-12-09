<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

/**
 * Pro update channel: offers new versions of Zavyn plugins from the licence store while the licence allows it.
 * Only regular plugins (a zavyn.manifest.php in their wp-content/plugins folder) can be offered, which covers
 * all four packages. WordPress never updates mu-plugins, so copies installed there (Bedrock, older installs)
 * update through Composer or a manual copy.
 *
 * The licence key never appears in a package URL WordPress stores or prints. The package is a site URL with a
 * signed token for one plugin, valid for 10 minutes and re-signed whenever the update_plugins transient is read.
 * When WordPress downloads it, upgrader_pre_download checks the token and the licence, then fetches the zip from
 * the store with the key, server-side. The site URL itself serves nothing.
 */
final class Updates
{
    public const PRO_FEATURE = 'pro_updates';
    private const CACHE = 'zavyn_updates'; // site transient: slug => latest() answer, for one hour
    public const TOKEN_TTL = 600;
    private const QUERY = 'zavyn_package';

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            self::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
        ]);
        add_filter('pre_set_site_transient_update_plugins', [self::class, 'inject']);
        add_filter('site_transient_update_plugins', [self::class, 'resign']);
        add_filter('upgrader_pre_download', [self::class, 'preDownload'], 10, 4);
    }

    /**
     * @param mixed $transient the update_plugins transient WordPress is about to save
     * @return mixed
     */
    public static function inject(mixed $transient): mixed
    {
        $provider = License::provider();
        if (!is_object($transient) || $provider === null || !License::allows(self::PRO_FEATURE)) {
            return $transient;
        }

        $cache = self::cache();
        $fetched = false;
        foreach (self::plugins() as $file => $data) {
            $slug = dirname($file);
            if (!array_key_exists($slug, $cache)) {
                $cache[$slug] = $provider->latest(License::key(), home_url(), $slug, (string) $data['Name']);
                $fetched = true;
            }
            $latest = $cache[$slug];
            if (!is_array($latest)) {
                continue;
            }

            $item = (object) [
                'id'          => $file,
                'slug'        => $slug,
                'plugin'      => $file,
                'new_version' => $latest['version'],
                'url'         => $latest['url'],
                'package'     => self::package($latest['package']) !== '' ? self::signedUrl($slug) : '',
            ];
            if (version_compare($latest['version'], (string) $data['Version'], '>')) {
                $transient->response[$file] = $item;
            } else {
                $transient->no_update[$file] = $item;
            }
        }

        if ($fetched) { // saving on every run would keep pushing the one-hour expiry back
            set_site_transient(self::CACHE, $cache, 3600);
        }
        return $transient;
    }

    /**
     * Fresh tokens for the Zavyn package URLs each time the update_plugins transient is read, so an update
     * clicked hours after the check still downloads.
     *
     * @param mixed $transient
     * @return mixed
     */
    public static function resign(mixed $transient): mixed
    {
        if (!is_object($transient)) {
            return $transient;
        }
        foreach (['response', 'no_update'] as $list) {
            foreach ((array) ($transient->{$list} ?? []) as $item) {
                if (is_object($item) && is_string($item->package ?? null) && self::isOurs($item->package) && is_string($item->slug ?? null)) {
                    $item->package = self::signedUrl($item->slug);
                }
            }
        }
        return $transient;
    }

    /**
     * Downloads a Zavyn package for WordPress: checks the token, the plugin being updated and the licence, then
     * fetches the zip from the store with the key. Other packages are left to WordPress.
     *
     * @param mixed $reply false, or what an earlier filter decided
     * @param array<string,mixed> $hookExtra holds 'plugin' (the plugin file) for plugin updates
     * @return mixed path of the downloaded zip, a WP_Error, or $reply untouched
     */
    public static function preDownload(mixed $reply, mixed $package, mixed $upgrader = null, array $hookExtra = []): mixed
    {
        if ($reply !== false || !is_string($package) || !self::isOurs($package)) {
            return $reply;
        }

        $slug = self::verify($package);
        if ($slug === '') {
            return new \WP_Error('zavyn_package_token', __('This update link has expired. Reload the page and try again.', 'zavyn-core'));
        }
        $plugins = self::plugins();
        $file = self::fileFor($plugins, $slug);
        $updating = (string) ($hookExtra['plugin'] ?? ''); // one plugin per token: it must be the one being updated
        if ($file === '' || ($updating !== '' && $updating !== $file)) {
            return new \WP_Error('zavyn_package_plugin', __('This update link is for another plugin.', 'zavyn-core'));
        }

        $provider = License::provider();
        if ($provider === null || !License::allows(self::PRO_FEATURE)) {
            return new \WP_Error('zavyn_package_licence', __('These updates need an active Pro licence.', 'zavyn-core'));
        }

        $cache = self::cache();
        $latest = $cache[$slug] ?? $provider->latest(License::key(), home_url(), $slug, (string) $plugins[$file]['Name']);
        $url = is_array($latest) ? self::package((string) $latest['package']) : '';
        if ($url === '') {
            return new \WP_Error('zavyn_package_store', __('The licence store did not offer this update.', 'zavyn-core'));
        }

        return download_url($url);
    }

    /** Site URL that names one plugin, with an HMAC (AUTH_KEY salt) over the slug and the expiry time. */
    public static function signedUrl(string $slug, ?int $now = null): string
    {
        $expires = ($now ?? time()) + self::TOKEN_TTL;
        return add_query_arg([self::QUERY => rawurlencode($slug), 'expires' => $expires, 'token' => self::sign($slug, $expires)], home_url('/'));
    }

    /** The plugin slug a package URL was signed for, or '' when it is forged, altered or expired. */
    public static function verify(string $url): string
    {
        parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $q);
        $slug = is_string($q[self::QUERY] ?? null) ? $q[self::QUERY] : '';
        $expires = is_string($q['expires'] ?? null) ? (int) $q['expires'] : 0;
        $token = is_string($q['token'] ?? null) ? $q['token'] : '';
        $now = time();
        if ($slug === '' || $expires < $now || $expires > $now + self::TOKEN_TTL || !hash_equals(self::sign($slug, $expires), $token)) {
            return '';
        }
        return $slug;
    }

    private static function sign(string $slug, int $expires): string
    {
        return hash_hmac('sha256', $slug . '|' . $expires, wp_salt('auth'));
    }

    /**
     * Matched on the query argument, not on home_url(): update_plugins is network-wide, so a URL signed on one
     * subsite (or under a home_url filter) must still be claimed and re-signed on another. verify() decides.
     */
    private static function isOurs(string $url): bool
    {
        parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $q);
        return isset($q[self::QUERY]);
    }

    /** @param array<string,array<string,string>> $plugins */
    private static function fileFor(array $plugins, string $slug): string
    {
        foreach (array_keys($plugins) as $file) {
            if (dirname($file) === $slug) {
                return $file;
            }
        }
        return '';
    }

    /**
     * Forgets the update list WordPress built under the previous licence state (it keeps it up to 12 hours) and the
     * store answers, so Dashboard > Updates shows the right offers straight after a licence is activated or deactivated.
     */
    public static function flush(): void
    {
        delete_site_transient('update_plugins');
        delete_site_transient(self::CACHE);
    }

    /** @return array<string,mixed> the latest() answers cached for the current key */
    private static function cache(): array
    {
        $cache = get_site_transient(self::CACHE);
        return is_array($cache) && ($cache['key'] ?? '') === hash('sha256', License::key()) ? $cache : ['key' => hash('sha256', License::key())];
    }

    /**
     * Zavyn plugins WordPress can update.
     *
     * @return array<string,array<string,string>> plugin file => header data
     */
    public static function plugins(): array
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return array_filter(
            get_plugins(),
            static fn(string $file): bool => dirname($file) !== '.' && is_readable(WP_PLUGIN_DIR . '/' . dirname($file) . '/zavyn.manifest.php'),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * The store download URL with the licence key and site URL, so the store can authorise it. Only used
     * server-side by preDownload(). The key is only added for the licence server's own host; any other package
     * URL is dropped.
     */
    public static function package(string $url): string
    {
        $host = wp_parse_url($url, PHP_URL_HOST);
        if ($url === '' || !is_string($host) || $host !== wp_parse_url(License::serverUrl(), PHP_URL_HOST)) {
            return '';
        }
        return add_query_arg(['license' => rawurlencode(License::key()), 'url' => rawurlencode(home_url())], $url);
    }
}
