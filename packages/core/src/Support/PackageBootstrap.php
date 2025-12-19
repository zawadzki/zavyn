<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

final class PackageBootstrap
{
    /**
     * Define common package constants.
     *
     * @param string $prefix Constant prefix, e.g. 'ZAVYN_SECURITY'
     * @param string $version Package version string
     * @param string $file __FILE__ from the calling package
     * @param string $slug Folder slug under mu-plugins/plugins, e.g. 'zavyn-security'
     * @param bool   $isMu Whether this package lives in mu-plugins
     */
    public static function defineConstants(
        string $prefix,
        string $version,
        string $file,
        string $slug,
        bool $isMu
    ): void {
        $prefix = strtoupper(trim($prefix));
        if ($prefix === '') {
            return;
        }

        $dir = dirname($file);

        self::def($prefix . '_VERSION', $version);
        self::def($prefix . '_FILE', $file);
        self::def($prefix . '_DIR', $dir);

        $base = $isMu ? 'mu-plugins' : 'plugins';
        $url  = content_url($base . '/' . trim($slug, '/') . '/');

        self::def($prefix . '_URL', $url);
    }

    /**
     * Show a standardized “Core required” notice (admin only).
     *
     * @param string $label Label, e.g. 'Zavyn Security'
     * @param string $textDomain Text domain for translations
     */
    public static function noticeCoreRequired(string $label, string $textDomain): void
    {
        add_action('admin_notices', static function () use ($label, $textDomain): void {
            printf(
                '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
                esc_html($label),
                esc_html__('Zavyn Core (MU) is required.', $textDomain)
            );
        });
    }

    private static function def(string $name, mixed $value): void
    {
        if (!defined($name)) {
            define($name, $value);
        }
    }
}
