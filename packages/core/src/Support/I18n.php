<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

final class I18n
{
    public static function loadPluginTextdomain(string $domain, string $pluginFile): void
    {
        load_plugin_textdomain(
            $domain,
            false,
            dirname(plugin_basename($pluginFile)) . '/languages'
        );
    }

    public static function loadMuPluginTextdomain(string $domain, string $pluginDir): void
    {
        $locale = determine_locale();

        // 1) Prefer languages shipped with the package dir
        $mofile = trailingslashit($pluginDir) . 'languages/' . $domain . '-' . $locale . '.mo';
        if (is_readable($mofile)) {
            load_textdomain($domain, $mofile);
            return;
        }

        // 2) Fallback: look inside actual mu-plugins directories
        $pattern = trailingslashit((string) WPMU_PLUGIN_DIR) . '*/languages/' . $domain . '-' . $locale . '.mo';
        $hits = glob($pattern) ?: [];

        foreach ($hits as $hit) {
            if (is_readable($hit)) {
                load_textdomain($domain, $hit);
                return;
            }
        }

        // 3) Last fallback (rare): try standard MU relative loading if plugin is under mu-plugins
        $dir = wp_normalize_path($pluginDir);
        $mu  = wp_normalize_path((string) WPMU_PLUGIN_DIR);
        $rel = trim(str_replace($mu, '', $dir), '/');

        if ($rel !== '' && !str_starts_with($rel, '..')) {
            load_muplugin_textdomain($domain, $rel . '/languages');
        }
    }

    public static function loadPackageTextdomain(string $domain, string $packageDir): void
    {
        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();

        // Prefer languages shipped with the package dir
        $mofile = trailingslashit($packageDir) . 'languages/' . $domain . '-' . $locale . '.mo';
        if (is_readable($mofile)) {
            load_textdomain($domain, $mofile);
            return;
        }

        // Fallback: wp-content/languages/plugins
        $global = trailingslashit(WP_LANG_DIR) . 'plugins/' . $domain . '-' . $locale . '.mo';
        if (is_readable($global)) {
            load_textdomain($domain, $global);
            return;
        }
    }
}
