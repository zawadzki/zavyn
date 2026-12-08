<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Admin\Settings\SecurityOptions;
use Zavyn\Security\Package as SecurityPackage;

final class UploadMimes
{
    /** @var list<string> */
    private const DENY_EXT = [
        'php', 'phtml', 'php3', 'php4', 'php5',
        'phar', 'cgi', 'pl', 'py', 'js',
    ];

    public static function register(Hooks $hooks): void
    {
        $hooks->filter(SecurityPackage::ID, 'upload_mimes', [self::class, 'filterMimes'], PHP_INT_MAX);
    }

    public static function filterMimes(array $mimes): array
    {
        foreach (self::DENY_EXT as $ext) {
            unset($mimes[$ext]);
        }

        unset($mimes['svg'], $mimes['svgz']);

        if (SecurityOptions::currentUserCanSvg()) {
            $mimes['svg'] = 'image/svg+xml'; // no svgz: compressed files cannot be sanitized
        }

        return $mimes;
    }
}
