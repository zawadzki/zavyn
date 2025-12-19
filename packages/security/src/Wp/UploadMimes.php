<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package;
use Zavyn\Security\Support\SecurityOptions;

final class UploadMimes
{
    /** @var list<string> */
    private const DENY_EXT = [
        'php', 'phtml', 'php3', 'php4', 'php5',
        'phar', 'cgi', 'pl', 'py', 'js',
    ];

    public static function register(Hooks $hooks): void
    {
        // Run very late so we override any plugin/theme that adds SVG.
        $hooks->filter(Package::ID, 'upload_mimes', [self::class, 'filterMimes'], PHP_INT_MAX);
    }

    public static function filterMimes(array $mimes): array
    {
        // Deny dangerous script-like types
        foreach (self::DENY_EXT as $ext) {
            unset($mimes[$ext]);
        }

        // Always deny SVG by default (override other plugins)
        unset($mimes['svg'], $mimes['svgz']);

        // Re-allow SVG ONLY for whitelisted users when toggle enabled
        if (SecurityOptions::currentUserCanSvg()) {
            $mimes['svg']  = 'image/svg+xml';
            $mimes['svgz'] = 'image/svg+xml';
        }

        return $mimes;
    }
}
