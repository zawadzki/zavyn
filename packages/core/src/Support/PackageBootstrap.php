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

        // Prefer deriving URL from actual file path under WP_CONTENT_DIR
        $url = self::dirUrlFromFile($file);

        // Fallback
        if ($url === '') {
            if ($isMu) {
                $url = content_url('mu-plugins/' . trim($slug, '/') . '/');
            } else {
                $url = plugin_dir_url($file);
            }
        }

        self::def($prefix . '_URL', $url);
    }

    private static function dirUrlFromFile(string $file): string
    {
        // Prefer the symlink path
        $filePath = wp_normalize_path($file);

        $contentDir = wp_normalize_path((string) WP_CONTENT_DIR);
        if ($contentDir !== '' && str_starts_with($filePath, $contentDir . '/')) {
            $rel    = ltrim(substr($filePath, strlen($contentDir)), '/');
            $relDir = trailingslashit(dirname($rel));
            return content_url($relDir);
        }

        // Fallback
        $fileReal = wp_normalize_path((string) realpath($file));
        if ($fileReal !== '' && is_file($fileReal) && $contentDir !== '' && str_starts_with($fileReal, $contentDir . '/')) {
            $rel    = ltrim(substr($fileReal, strlen($contentDir)), '/');
            $relDir = trailingslashit(dirname($rel));
            return content_url($relDir);
        }

        return '';
    }

    /**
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
            return;
        }

        if (
            defined('WP_DEBUG') &&
            WP_DEBUG &&
            constant($name) !== $value
        ) {
            error_log(sprintf(
                '[Zavyn] Constant %s already defined with different value. Existing: %s | New: %s',
                $name,
                var_export(constant($name), true),
                var_export($value, true)
            ));
        }
    }
}
