<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use Zavyn\Core\Admin\Settings\SecuritySettings;

final class UploadMimes
{
    public static function register(): void
    {
        // Run very late so we override any plugin/theme that adds SVG.
        add_filter('upload_mimes', [self::class, 'filterMimes'], PHP_INT_MAX);
    }

    public static function filterMimes(array $mimes): array
    {
        // Deny dangerous script-like types
        unset(
            $mimes['php'], $mimes['phtml'], $mimes['php3'], $mimes['php4'], $mimes['php5'],
            $mimes['phar'], $mimes['cgi'], $mimes['pl'], $mimes['py'], $mimes['js']
        );

        // Always deny SVG by default (override other plugins)
        unset($mimes['svg'], $mimes['svgz']);

        // Re-allow SVG ONLY for whitelisted users when toggle enabled
        if (SecuritySettings::svgAllowedForCurrentUser()) {
            $mimes['svg']  = 'image/svg+xml';
            $mimes['svgz'] = 'image/svg+xml';
        }

        return $mimes;
    }
}
