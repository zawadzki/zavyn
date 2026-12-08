<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

/**
 * Pro update channel: offers new versions of Zavyn plugins from the licence store while the licence allows it.
 * Only regular plugins (a zavyn.manifest.php in their wp-content/plugins folder) can be offered, which covers
 * all four packages. WordPress never updates mu-plugins, so copies installed there (Bedrock, older installs)
 * update through Composer or a manual copy.
 */
final class Updates
{
    public const PRO_FEATURE = 'pro_updates';
    private const CACHE = 'zavyn_updates'; // site transient: slug => latest() answer, for one hour

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            self::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
        ]);
        add_filter('pre_set_site_transient_update_plugins', [self::class, 'inject']);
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

        $cache = get_site_transient(self::CACHE);
        $cache = is_array($cache) && ($cache['key'] ?? '') === hash('sha256', License::key()) ? $cache : ['key' => hash('sha256', License::key())];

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
                'package'     => self::package($latest['package']),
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
     * The download URL with the licence key and site URL, so the store can authorise it. The key is only
     * added for the licence server's own host; any other package URL is dropped.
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
